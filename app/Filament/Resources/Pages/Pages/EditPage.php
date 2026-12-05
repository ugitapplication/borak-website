<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\PageStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\Pages\Concerns\PreparesPageData;
use App\Filament\Resources\Pages\PageResource;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Pages\PagePreviewSnapshot;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;

class EditPage extends EditRecord
{
    use HandlesPendingEdits;
    use PreparesPageData;

    protected static string $resource = PageResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * The page editor uses the full screen: the content column and the
     * Publishing sidebar share the width instead of squeezing into the
     * panel's default narrow container.
     */
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    /**
     * Show the stored UTC publication time as a wall-clock time in the
     * configured publication timezone.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if ($this->record instanceof Page && $this->record->status === PageStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($this->record->published_at);
        }

        if ($this->record instanceof Page) {
            // Rehydrate the Builder: one item per persisted block, carrying
            // the stable uuid in `data._key` so block identity survives
            // Builder's own uuid regeneration.
            $data['blocks'] = $this->record->blocks()
                ->get()
                ->map(fn (PageBlock $block): array => [
                    'type' => $block->block_type,
                    'data' => array_merge(
                        [
                            '_key' => $block->uuid,
                            '_label' => $block->label,
                            '_enabled' => (bool) $block->is_enabled,
                        ],
                        $block->config ?? [],
                    ),
                ])
                ->values()
                ->all();
        }

        // A Changed page reopens with its pending edits, not the live
        // content, so the editor keeps working on what they last saved.
        if ($this->record instanceof Page) {
            $data = PendingChanges::formDataFor($this->record, $data);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        [$slug, $status] = $this->normalizeSlugAndStatus($data);

        $this->guardHomepageIdentity($actor, $slug, $this->record);

        $data['slug'] = $slug;
        $data['status'] = $status->value;
        $data['updated_by'] = $actor->getKey();

        $data = $this->normalizePublication($data, $this->record);

        // Validates the blocks payload and strips it from $data; the rows are
        // persisted inside handleRecordUpdate's transaction.
        $blockRows = $this->extractBlocksPayload($data);

        $candidate = $this->record->replicate();
        $candidate->fill($data);

        $this->guardStatusTransition($actor, $candidate, $this->record, $blockRows);

        return $data;
    }

    /**
     * Update the Page and its content references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the content update back.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $beforeStatus = $record instanceof Page ? $record->status->value : null;
        $beforePublishedAt = $record instanceof Page ? $record->published_at : null;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Model {
            // A live page keeps its public content: the edits are held as
            // pending changes and the live row is never touched.
            if ($record instanceof Page && $this->isPendingSave($record, $data)) {
                return $this->savePendingEdits($record, $data, $actor, $beforeStatus, $beforePublishedAt, [
                    'blocks' => $this->pendingBlockRows,
                ]);
            }

            try {
                $record = parent::handleRecordUpdate($record, $data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                    throw ValidationException::withMessages([
                        'data.slug' => 'This slug is already in use. Please choose another.',
                    ]);
                }

                throw $e;
            }

            if ($record instanceof Page) {
                if ($this->pendingBlockRows !== null) {
                    $this->syncBlockRows($record, $this->pendingBlockRows, $actor);
                }

                $this->syncPageMediaReferences($record);

                app(ContentRevisionRecorder::class)->record($record, $actor, null, ContentRevision::ORIGIN_SAVE);

                $willBeExposed = $record->status === PageStatus::Published || $record->status === PageStatus::Scheduled;
                $wasExposed = in_array($beforeStatus, [PageStatus::Published->value, PageStatus::Scheduled->value], true);

                // The approval gate runs only when this save newly exposes
                // the page (draft → published/scheduled). An edit to a page
                // that is already live saves normally: the new revision is
                // recorded and the review state turns stale until it is
                // approved again, but the editor is never blocked from
                // saving their work. Gating every edit on the approved
                // fingerprint made a published page uneditable — any change
                // created a new revision, the fingerprint no longer matched
                // the approval, and the whole save rolled back.
                if ($willBeExposed && ! $wasExposed) {
                    app(ReviewIntegrity::class)->assertPublishable(
                        $record,
                        $record->content_type === Page::CONTENT_TYPE_BLOCKS ? Block::VALIDATION_KEY : 'data.content',
                    );
                }

                $this->recordPublicationEvent($record, $beforeStatus, $beforePublishedAt, $actor);
            }

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->publishChangesAction(),
            Action::make('publish')
                ->label(fn (): string => $this->record instanceof Page && $this->record->isScheduled() ? 'Publish now' : 'Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(fn (): string => ($this->record instanceof Page && $this->record->isScheduled()
                    ? 'This page is scheduled. Publishing now ignores the scheduled time and makes it public immediately.'
                    : 'The page will become publicly accessible immediately.').' Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Page && ($this->record->isDraft() || $this->record->isScheduled()))
                ->authorize('publish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    try {
                        app(PublicationService::class)->publish($this->getRecord(), $actor);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Publication blocked')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    $this->fillForm();
                }),
            Action::make('unpublish')
                ->label('Unpublish')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('The page will be hidden from public visitors. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Page && $this->record->isPublished())
                ->hidden(fn (): bool => $this->record instanceof Page && $this->record->isHomepage())
                ->authorize('unpublish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    app(PublicationService::class)->unpublish($this->getRecord(), $actor);

                    $this->fillForm();
                }),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->authorize('view')
                ->action(function (): void {
                    $this->previewDraft();
                }),
            Action::make('visual-editor')
                ->label('Visual editor')
                ->icon(Heroicon::OutlinedPaintBrush)
                ->url(fn (): string => PageResource::getUrl('visual-editor', ['record' => $this->record]))
                ->authorize('update'),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (): string => PageResource::getUrl('history', ['record' => $this->record]))
                ->authorize('view'),
            ViewAction::make()
                ->authorize('view'),
            DeleteAction::make()
                ->authorize('delete')
                ->hidden(fn (): bool => $this->record instanceof Page && $this->record->isHomepage()),
        ];
    }

    /**
     * Send the editor to the responsive preview. The current form state is
     * dehydrated exactly as it would be on save (RichEditor content goes
     * back to HTML) and validated block-by-block before being stored as a
     * short-lived, server-side snapshot — only an opaque nonce travels in
     * the URL. When the draft cannot be validated, the saved version is
     * previewed instead.
     */
    protected function previewDraft(): void
    {
        $state = $this->form->getStateSnapshot();

        try {
            $snapshot = $this->draftSnapshot($state);
        } catch (ValidationException) {
            Notification::make()
                ->title('Fix the validation errors to preview the current state')
                ->body('The last saved version will be shown instead.')
                ->warning()
                ->send();

            $this->redirect(route('admin.pages.preview', ['page' => $this->record]));

            return;
        }

        $nonce = app(PagePreviewSnapshot::class)->store((int) $this->record->getKey(), $snapshot);

        $this->redirect(route('admin.pages.preview', ['page' => $this->record, 'state' => $nonce]));
    }

    /**
     * Reduce the dehydrated form snapshot to a render-safe snapshot. Block
     * configs pass through the exact same server-side validation used on
     * save, so the preview can never be fed data the persisted path would
     * reject. (The snapshot is dehydrated — RichEditor content is HTML, not
     * the raw ProseMirror document Livewire keeps.)
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function draftSnapshot(array $state): array
    {
        $contentType = ($state['content_type'] ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS
            ? Page::CONTENT_TYPE_BLOCKS
            : Page::CONTENT_TYPE_HTML;

        // Blocks are only validated (and only rendered) in blocks mode — an
        // html-mode draft must not be blocked by an unrelated block payload.
        $blockRows = $contentType === Page::CONTENT_TYPE_BLOCKS
            ? $this->extractBlocksPayload($state)
            : [];

        return [
            'title' => (string) ($state['title'] ?? ''),
            'slug' => (string) ($state['slug'] ?? $this->record->slug),
            'excerpt' => $state['excerpt'] ?? null,
            'content' => $contentType === Page::CONTENT_TYPE_HTML ? ($state['content'] ?? null) : null,
            'content_type' => $contentType,
            'template' => $state['template'] ?? null,
            'meta_title' => $state['meta_title'] ?? null,
            'meta_description' => $state['meta_description'] ?? null,
            'canonical_url' => $state['canonical_url'] ?? null,
            'blocks' => $blockRows,
        ];
    }
}
