<?php

namespace App\Filament\Resources\Pages\Concerns;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use DateTimeInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesPageData
{
    /**
     * Block rows validated during the form mutation, awaiting persistence
     * inside the same transaction as the Page write.
     *
     * @var array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, media_ids: array<int, int>}>|null
     */
    protected ?array $pendingBlockRows = null;

    /**
     * @var array<int, int>|null
     */
    protected ?array $pendingBlockMediaIds = null;

    /**
     * Derive the save status from the "Publish at" time, now that no
     * status radio exists to choose Scheduled with. Only the time the
     * editor actually saw may change the status: when the picker was
     * hidden (an editor without publish permission, or a live page) its
     * key is absent from the data, and a scheduled page keeps its
     * schedule instead of silently dropping back to draft.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function resolveScheduleChoice(array $data, ?Page $original = null): array
    {
        $live = $original !== null && ($original->isPublished() || $original->isChanged());

        if ($live) {
            return $data;
        }

        if (! array_key_exists('scheduled_for', $data)) {
            return $data;
        }

        if (filled($data['scheduled_for'])) {
            $data['status'] = PageStatus::Scheduled->value;
        } elseif (($data['status'] ?? null) === PageStatus::Scheduled->value) {
            $data['status'] = PageStatus::Draft->value;
        }

        return $data;
    }

    /**
     * Saving never publishes, and scheduling is a publish permission:
     * the hidden status field carries the current status, so a value
     * that would newly expose the page can only arrive by tampering —
     * reject it with a form error on the field, not a 403. A live page
     * keeps its status (Published/Changed carry through the save), and
     * a page that is already scheduled stays scheduled.
     */
    protected function guardPublicationViaSave(User $actor, PageStatus $status, ?Page $original = null): void
    {
        $alreadyLive = $original !== null && in_array($original->status, [PageStatus::Published, PageStatus::Changed], true);

        if ($status === PageStatus::Published && ! $alreadyLive) {
            throw ValidationException::withMessages([
                'data.status' => 'Saving never publishes. Publish from the status card once the page is saved.',
            ]);
        }

        if ($status === PageStatus::Scheduled && $original?->status !== PageStatus::Scheduled && ! $actor->can(Permissions::PAGES_PUBLISH)) {
            throw ValidationException::withMessages([
                'data.scheduled_for' => 'Only a user with publish permission can schedule a page.',
            ]);
        }
    }

    /**
     * Normalise the slug and status coming from the form.
     *
     * The form generates a slug from the title, but a server-side fallback and
     * guard keep direct requests and future integrations safe.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: PageStatus}
     */
    protected function normalizeSlugAndStatus(array $data): array
    {
        $slug = Str::slug((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Str::slug((string) ($data['title'] ?? ''));
        }

        if ($slug === '') {
            throw ValidationException::withMessages([
                'data.slug' => 'Enter a valid slug containing letters or numbers.',
            ]);
        }

        if (Page::isReservedSlug($slug)) {
            throw ValidationException::withMessages([
                'data.slug' => 'This slug is reserved by the system. Choose another one.',
            ]);
        }

        return [$slug, PageStatus::fromInput($data['status'] ?? null, PageStatus::Draft)];
    }

    /**
     * Protect the homepage identity independently of the form controls.
     *
     * - An existing homepage can never be renamed away from its fixed slug.
     * - Creating or claiming the homepage slug requires publish capability.
     * - A second homepage (including a soft-deleted row that still occupies
     *   the unique slug) is rejected with a friendly validation message.
     */
    protected function guardHomepageIdentity(User $actor, string $slug, ?Page $original = null): void
    {
        $homeSlug = Page::homeSlug();

        if ($original?->isHomepage()) {
            if ($slug !== $homeSlug) {
                throw ValidationException::withMessages([
                    'data.slug' => 'The homepage address is fixed at / and cannot be changed.',
                ]);
            }

            return;
        }

        if ($slug !== $homeSlug) {
            return;
        }

        if (! $actor->can(Permissions::PAGES_PUBLISH)) {
            throw ValidationException::withMessages([
                'data.slug' => 'Creating or claiming the homepage requires publish permission.',
            ]);
        }

        $query = Page::withTrashed()->homepage();

        if ($original !== null) {
            $query->whereKeyNot($original->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'data.slug' => 'A homepage already exists. Edit the existing homepage instead of creating another.',
            ]);
        }
    }

    /**
     * Convert the publication status and scheduled datetime from the form into
     * the columns that are persisted.
     *
     * The datetime is entered in config('publishing.timezone') and stored as
     * UTC; publishing immediately always records the actual publication time.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePublication(array $data, ?Page $original = null): array
    {
        $status = PageStatus::fromInput($data['status'] ?? null, PageStatus::Draft) ?? PageStatus::Draft;
        $scheduledFor = $data['scheduled_for'] ?? null;

        unset($data['scheduled_for']);

        if ($status === PageStatus::Scheduled) {
            $utc = PublicationSchedule::toUtc($scheduledFor);

            if ($utc === null) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'Choose the date and time when the page should be published.',
                ]);
            }

            if (! PublicationSchedule::isFuture($utc)) {
                throw ValidationException::withMessages([
                    'data.scheduled_for' => 'The scheduled publication time must be in the future.',
                ]);
            }

            $data['published_at'] = $utc;

            return $data;
        }

        if ($status === PageStatus::Published) {
            $data['published_at'] = $original?->status === PageStatus::Published
                && $original->published_at !== null
                    ? $original->published_at
                    : now();

            return $data;
        }

        $data['published_at'] = null;

        return $data;
    }

    /**
     * Pull the Builder's `blocks` payload out of the form data, validate it
     * server-side end to end, and remember the rows for the persistence
     * step so everything lands in one transaction.
     *
     * The payload shape is: list<array{type: string, data: array<string, mixed>}>.
     * `data` carries the block configuration plus three administrative keys:
     * `_key` (stable uuid chosen by the form), `_label` (optional internal
     * label) and `_enabled` (visibility toggle).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, media_ids: array<int, int>}>
     *
     * @throws ValidationException
     */
    protected function extractBlocksPayload(array &$data): array
    {
        $payload = $data['blocks'] ?? null;
        unset($data['blocks']);

        if ($payload === null) {
            $this->pendingBlockRows = null;
            $this->pendingBlockMediaIds = null;

            return [];
        }

        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                Block::VALIDATION_KEY => 'The blocks payload is malformed.',
            ]);
        }

        $registry = app(BlockRegistry::class);
        $rows = [];
        $seenUuids = [];

        foreach (array_values($payload) as $index => $item) {
            try {
                if (! is_array($item) || ! is_string($item['type'] ?? null) || $item['type'] === '') {
                    throw ValidationException::withMessages([
                        Block::VALIDATION_KEY => 'A block is missing its type.',
                    ]);
                }

                $type = $item['type'];
                $definition = $registry->get($type);

                if ($definition === null) {
                    throw ValidationException::withMessages([
                        Block::VALIDATION_KEY => "The block type [{$type}] is not supported.",
                    ]);
                }

                $state = is_array($item['data'] ?? null) ? $item['data'] : [];

                $administrativeLabel = $state['_label'] ?? null;
                $enabled = $state['_enabled'] ?? true;
                $key = $state['_key'] ?? null;

                unset($state['_key'], $state['_label'], $state['_enabled']);

                $config = $definition->validatedConfig($state);

                $label = $this->normalizeAdministrativeLabel($administrativeLabel);
                $isEnabled = $this->normalizeEnabled($enabled);
                $uuid = $this->normalizeBlockUuid($key, $seenUuids);
                $seenUuids[$uuid] = true;

                $rows[] = [
                    'uuid' => $uuid,
                    'block_type' => $type,
                    'sort_order' => $index,
                    'schema_version' => $definition->schemaVersion(),
                    'config' => $config,
                    'label' => $label,
                    'is_enabled' => $isEnabled,
                    'media_ids' => $definition->mediaIds($config),
                ];
            } catch (ValidationException $e) {
                throw ValidationException::withMessages([
                    Block::VALIDATION_KEY => sprintf(
                        'Block %d — %s',
                        $index + 1,
                        collect($e->errors())->flatten()->implode(' '),
                    ),
                ]);
            }
        }

        $this->pendingBlockRows = $rows;
        $this->pendingBlockMediaIds = collect($rows)
            ->flatMap(fn (array $row): array => $row['media_ids'])
            ->unique()
            ->sort()
            ->values()
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function normalizeAdministrativeLabel(mixed $label): ?string
    {
        if ($label === null) {
            return null;
        }

        if (! is_string($label) && ! is_numeric($label)) {
            throw ValidationException::withMessages([
                Block::VALIDATION_KEY => 'A block label must be text.',
            ]);
        }

        $label = trim((string) $label);

        if (mb_strlen($label) > 80) {
            throw ValidationException::withMessages([
                Block::VALIDATION_KEY => 'A block label may not be longer than 80 characters.',
            ]);
        }

        return $label !== '' ? $label : null;
    }

    protected function normalizeEnabled(mixed $enabled): bool
    {
        if (is_bool($enabled)) {
            return $enabled;
        }

        if (is_int($enabled) || $enabled === 0 || $enabled === 1) {
            return (bool) $enabled;
        }

        if (is_string($enabled)) {
            $filtered = filter_var($enabled, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $filtered ?? true;
        }

        return true;
    }

    /**
     * Accept the form-chosen uuid, or assign a fresh one when missing
     * (newly added blocks) or duplicated (cloned blocks copy state verbatim).
     *
     * @param  array<string, bool>  $seenUuids
     */
    protected function normalizeBlockUuid(mixed $key, array $seenUuids): string
    {
        $uuid = is_string($key) && Str::isUuid($key)
            ? strtolower($key)
            : (string) Str::uuid();

        if (isset($seenUuids[$uuid])) {
            $uuid = (string) Str::uuid();
        }

        return $uuid;
    }

    /**
     * Persist the validated rows onto the page. Runs inside the surrounding
     * database transaction; removed blocks are deleted, retained blocks are
     * upserted by their stable uuid, sort_order follows the form order.
     *
     * @param  array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, media_ids: array<int, int>}>  $rows
     */
    protected function syncBlockRows(Page $page, array $rows, User $actor): void
    {
        $existing = $page->blocks()->get()->keyBy('uuid');

        $keptUuids = [];

        foreach ($rows as $row) {
            $current = $existing->get($row['uuid']);

            // Foreign-page UUID ownership: a block UUID belonging to another
            // page must never be reassigned through an upsert. Reject before
            // touching the database so no cross-page block leakage can occur.
            if ($current === null && PageBlock::query()
                ->where('uuid', $row['uuid'])
                ->where('page_id', '!=', $page->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    Block::VALIDATION_KEY => sprintf(
                        'Block [%s] belongs to another page and cannot be reassigned.',
                        $row['uuid'],
                    ),
                ]);
            }

            PageBlock::query()->updateOrCreate(
                ['uuid' => $row['uuid'], 'page_id' => $page->id],
                [
                    'block_type' => $row['block_type'],
                    'sort_order' => $row['sort_order'],
                    'schema_version' => $row['schema_version'],
                    'config' => $row['config'],
                    'label' => $row['label'],
                    'is_enabled' => $row['is_enabled'],
                    'created_by' => $current?->created_by ?? $actor->id,
                    'updated_by' => $actor->id,
                ],
            );

            $keptUuids[] = $row['uuid'];
        }

        $page->blocks()->whereNotIn('uuid', $keptUuids)->delete();

        // Keep the in-memory relation consistent for the renderer and for
        // isPublishable() after the save.
        $page->unsetRelation('blocks');
    }

    /**
     * Union of every media id referenced by the page's *persisted* blocks.
     * The pending rows are preferred when present; otherwise the database is
     * read (defensive fallback — normally the stash is filled by this point).
     *
     * @return array<int, int>
     */
    protected function blockMediaIds(Page $page): array
    {
        if ($this->pendingBlockMediaIds !== null) {
            return $this->pendingBlockMediaIds;
        }

        $registry = app(BlockRegistry::class);
        $ids = [];

        foreach ($page->blocks()->get(['block_type', 'config']) as $row) {
            $definition = $registry->get((string) $row->block_type);

            if ($definition === null) {
                continue;
            }

            try {
                $ids = [...$ids, ...$definition->mediaIds((array) $row->config)];
            } catch (\Throwable) {
                // A malformed stored config must not silently extend the
                // reference set; it is rejected at save and skipped at render.
                continue;
            }
        }

        $unique = array_unique(array_map('intval', $ids));
        sort($unique);

        return $unique;
    }

    /**
     * Enforce the publishing lifecycle on the server, independently of the
     * Filament action visibility.
     */
    protected function guardStatusTransition(User $actor, Page $candidate, ?Page $original = null, ?array $blockRows = null): void
    {
        $wasPublished = $original?->status === PageStatus::Published;
        $wasScheduled = $original?->status === PageStatus::Scheduled;
        $willBePublished = $candidate->status === PageStatus::Published;
        $willBeScheduled = $candidate->status === PageStatus::Scheduled;

        // The homepage is the front door of the site: once it is live, it
        // must stay published. Taking it down serves the bare fallback page
        // to every visitor. A homepage that has never been published yet
        // can still be saved as a draft while it is being built.
        if ($original?->isHomepage() && ($wasPublished || $wasScheduled) && ! $willBePublished && $candidate->status !== PageStatus::Changed) {
            throw ValidationException::withMessages([
                'data.status' => 'The homepage must stay published — it is the front door of the site. Edit its content instead of taking it down.',
            ]);
        }

        // Changed counts as exposed on both sides: a live page whose edits
        // are held as pending changes is still live, and saving it must
        // not be treated as taking it down.
        $wasExposed = $wasPublished || $wasScheduled || $original?->status === PageStatus::Changed;
        $willBeExposed = $willBePublished || $willBeScheduled || $candidate->status === PageStatus::Changed;

        // Attach the publishability error to the field the editor can act on:
        // the blocks field in builder mode, the rich text field otherwise.
        $isBlocksCandidate = $candidate->content_type === Page::CONTENT_TYPE_BLOCKS;
        $contentKey = $isBlocksCandidate ? Block::VALIDATION_KEY : 'data.content';
        $contentMessage = $isBlocksCandidate
            ? 'Add at least one enabled block before publishing or scheduling.'
            : 'Add page content before publishing or scheduling.';

        if ($willBeExposed && ! $wasExposed) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);

            if (! $this->isCandidatePublishable($candidate, $blockRows)) {
                throw ValidationException::withMessages([
                    $contentKey => $contentMessage,
                ]);
            }
        }

        // A scheduled page must stay publishable: the scheduler will make it
        // public without any further review.
        if ($willBeScheduled && ! $this->isCandidatePublishable($candidate, $blockRows)) {
            throw ValidationException::withMessages([
                $contentKey => $contentMessage,
            ]);
        }

        // A blocks page that remains exposed must keep at least one enabled,
        // supported block; otherwise its public body would render empty.
        // This is generic to every blocks page, not a homepage-only rule.
        if ($isBlocksCandidate && $willBeExposed && ! $this->isCandidatePublishable($candidate, $blockRows)) {
            throw ValidationException::withMessages([
                $contentKey => $contentMessage,
            ]);
        }

        if ($wasExposed && ! $willBeExposed) {
            abort_unless($actor->can(Permissions::PAGES_PUBLISH), 403);
        }
    }

    /**
     * Publishability check for a form candidate. Freshly created blocks
     * pages have no persisted rows yet, so the pending payload is used
     * when provided; otherwise the model's own rules apply.
     *
     * @param  array<int, array{is_enabled: bool, block_type: string}>|null  $blockRows
     */
    protected function isCandidatePublishable(Page $candidate, ?array $blockRows): bool
    {
        if ($candidate->content_type === Page::CONTENT_TYPE_BLOCKS && $blockRows !== null) {
            if (blank($candidate->title) || blank($candidate->slug)) {
                return false;
            }

            $registry = app(BlockRegistry::class);

            foreach ($blockRows as $row) {
                if ($row['is_enabled'] && $registry->has($row['block_type'])) {
                    return true;
                }
            }

            return false;
        }

        // No pending rows (a status-only transition): the persisted blocks
        // decide. Draft saves are lenient, so persisted blocks may be
        // incomplete — those must not go public.
        if ($candidate->content_type === Page::CONTENT_TYPE_BLOCKS && $candidate->exists) {
            try {
                app(PageDocumentValidator::class)->assertBlocksPublishable(
                    $candidate->blocks()->get()->map(static fn ($block): array => [
                        'block_type' => (string) $block->block_type,
                        'config' => is_array($block->config) ? $block->config : [],
                        'is_enabled' => (bool) $block->is_enabled,
                    ])->all(),
                );
            } catch (ValidationException) {
                return false;
            }

            return ! blank($candidate->title) && ! blank($candidate->slug);
        }

        return $candidate->isPublishable();
    }

    /**
     * Record the publication lifecycle event for a saved page.
     *
     * The recorder derives the event from the before/after status pair, so
     * ordinary edits that do not touch publication produce no event.
     */
    protected function recordPublicationEvent(
        Page $page,
        ?string $beforeStatus,
        ?DateTimeInterface $beforePublicationDate,
        User $actor,
    ): void {
        app(PublicationRecorder::class)->recordStatusChange(
            $page,
            $beforeStatus,
            $page->status->value,
            $beforePublicationDate,
            $page->published_at,
            $actor,
        );
    }

    /**
     * Replace the Page's content references with the public images currently
     * present in its stored HTML (rich text mode) and in its persisted blocks
     * (page builder mode).
     *
     * Both fields are synced from their *stored* values, so switching
     * composition modes never orphans the media the preserved content still
     * references. Must run inside the same database transaction as the Page
     * write so a rejected or failed reference update rolls everything back.
     */
    protected function syncPageMediaReferences(Page $page): void
    {
        if ($page->content_type === Page::CONTENT_TYPE_HTML) {
            $ids = app(PageMediaReferenceExtractor::class)->extract((string) $page->content);

            app(MediaReferenceSynchronizer::class)->sync(
                $page,
                PageMediaReferenceExtractor::REFERENCE_FIELD,
                $ids,
            );
        }

        app(MediaReferenceSynchronizer::class)->sync(
            $page,
            Block::MEDIA_REFERENCE_FIELD,
            $this->blockMediaIds($page),
        );
    }
}
