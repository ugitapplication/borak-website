<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\PageStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\Pages\Concerns\PreparesPageData;
use App\Filament\Resources\Pages\PageResource;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Permissions;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;

class CreatePage extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesPageData;

    protected static string $resource = PageResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * The page editor uses the full screen, matching the edit page.
     */
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    /**
     * Prefill the dedicated "Create homepage" entry point. The address and
     * composition mode are defaults only; the author still controls the
     * title, content, SEO and publication state.
     */
    public function mount(): void
    {
        parent::mount();

        if (! request()->boolean('homepage')) {
            return;
        }

        abort_unless(Auth::user()?->can(Permissions::PAGES_PUBLISH), 403);

        $this->form->fill([
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);
    }

    /**
     * After creating, land back in the editor instead of the read-only
     * View page, so the author can keep building the page they started.
     */
    protected function getRedirectUrl(): string
    {
        return PageResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    /**
     * On a narrow screen the sticky bar fits in one row: Save draft
     * stays visible and the secondary actions move into a "More
     * actions" overflow menu. The standalone buttons are hidden below
     * the sm breakpoint and the menu is hidden from it, so each action
     * exists exactly once at any width (the grouped copies are
     * renamed, so they never collide with the standalone ones).
     *
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        $secondary = [];

        if ($this->canCreateAnother()) {
            $secondary[] = $this->getCreateAnotherFormAction()->name('create_another_overflow');
        }

        $secondary[] = $this->getCancelFormAction()->name('cancel_overflow');

        return [
            $this->getCreateFormAction()->extraAttributes(['class' => 'borak-pill-btn']),
            ...($this->canCreateAnother() ? [$this->getCreateAnotherFormAction()->extraAttributes(['class' => 'max-sm:hidden'])] : []),
            $this->getCancelFormAction()
                ->extraAttributes(['class' => 'max-sm:hidden']),
            ActionGroup::make($secondary)
                ->label('More actions')
                ->icon(Heroicon::OutlinedEllipsisHorizontal)
                ->color('gray')
                ->button()
                ->extraDropdownAttributes(['class' => 'sm:hidden']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $data = $this->resolveScheduleChoice($data);

        [$slug, $status] = $this->normalizeSlugAndStatus($data);

        $this->guardPublicationViaSave($actor, $status);

        $this->guardHomepageIdentity($actor, $slug);

        $data['slug'] = $slug;
        $data['status'] = $status->value;

        $data = $this->normalizePublication($data);

        // Validates the blocks payload and strips it from $data; the rows are
        // persisted inside handleRecordCreation's transaction.
        $blockRows = $this->extractBlocksPayload($data);

        $candidate = new Page($data);

        $this->guardStatusTransition($actor, $candidate, blockRows: $blockRows);

        $data['created_by'] = $actor->getKey();
        $data['updated_by'] = $actor->getKey();

        return $data;
    }

    /**
     * Create the Page and its content references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the Page insert back.
     */
    protected function handleRecordCreation(array $data): Page
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): Page {
            try {
                /** @var Page $page */
                $page = parent::handleRecordCreation($data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                    throw ValidationException::withMessages([
                        'data.slug' => 'This slug is already in use. Please choose another.',
                    ]);
                }

                throw $e;
            }

            if ($this->pendingBlockRows !== null) {
                $this->syncBlockRows($page, $this->pendingBlockRows, $actor);
            }

            $this->syncPageMediaReferences($page);

            app(ContentRevisionRecorder::class)->record($page, $actor, 'Initial version.', ContentRevision::ORIGIN_CREATE);

            if ($page->status === PageStatus::Published || $page->status === PageStatus::Scheduled) {
                app(ReviewIntegrity::class)->assertPublishable(
                    $page,
                    $page->content_type === Page::CONTENT_TYPE_BLOCKS ? Block::VALIDATION_KEY : 'data.content',
                );
            }

            $this->recordPublicationEvent($page, null, null, $actor);

            return $page;
        });
    }
}
