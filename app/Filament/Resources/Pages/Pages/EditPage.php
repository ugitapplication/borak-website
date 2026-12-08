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
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
    use HandlesPendingEdits {
        HandlesPendingEdits::getSaveFormAction as traitGetSaveFormAction;
    }
    use PreparesPageData;

    protected static string $resource = PageResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * Opaque nonce for the draft snapshot shown in the Preview tab. Null
     * means the tab shows the last saved version; set by
     * refreshPagePreview() when the editor asks to see unsaved edits.
     */
    public ?string $previewNonce = null;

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

        $data = $this->resolveScheduleChoice($data, $this->record instanceof Page ? $this->record : null);

        [$slug, $status] = $this->normalizeSlugAndStatus($data);

        $this->guardPublicationViaSave($actor, $status, $this->record instanceof Page ? $this->record : null);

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
        // One status, one primary action (audit §4.2): the header keeps
        // only Preview. Save is the sticky form action, and the one
        // status action lives in the status card at the top of the form.
        // Delete lives in the list row menu; Unpublish is a text link in
        // the status card; the review actions moved into the card too.
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->authorize('view')
                ->action(function (): void {
                    $this->previewDraft();
                }),
        ];
    }

    /**
     * The Save button always says "Save changes": saving never
     * publishes, on a draft or on a live page, so the button must never
     * promise a draft it is not making or a publication it will not do.
     */
    protected function getSaveFormAction(): Action
    {
        return $this->traitGetSaveFormAction()
            ->label('Save changes')
            ->extraAttributes(['class' => 'borak-pill-btn']);
    }

    /**
     * On a narrow screen the sticky bar fits in one row: Save stays
     * visible and Cancel moves into a "More actions" overflow menu.
     * The standalone Cancel is hidden below the sm breakpoint and the
     * menu is hidden from it, so exactly one Cancel exists at any
     * width (the grouped copy is renamed, so the two never collide).
     *
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction()
                ->extraAttributes(['class' => 'max-sm:hidden']),
            ActionGroup::make([
                $this->getCancelFormAction()->name('cancel_overflow'),
            ])
                ->label('More actions')
                ->icon(Heroicon::OutlinedEllipsisHorizontal)
                ->color('gray')
                ->button()
                ->extraDropdownAttributes(['class' => 'sm:hidden']),
        ];
    }

    /**
     * Re-read the record and refill the form after a status-card action
     * (publish, submit, unpublish) changes it, so the card immediately
     * shows the new state. Called from the card's actions via the
     * Livewire component.
     */
    public function refreshAfterStatusChange(): void
    {
        $this->record?->refresh();
        $this->fillForm();
    }

    /**
     * Build a draft snapshot from the current (possibly unsaved) form
     * state and point the Preview tab iframe at it, so the tab shows the
     * edits as they stand instead of the last saved version. Reuses the
     * same validation as the header Preview action; when the draft
     * cannot be validated the tab keeps showing the saved version.
     */
    public function refreshPagePreview(): void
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

            return;
        }

        $this->previewNonce = app(PagePreviewSnapshot::class)->store((int) $this->record->getKey(), $snapshot);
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
