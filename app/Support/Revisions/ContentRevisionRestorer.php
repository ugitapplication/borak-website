<?php

namespace App\Support\Revisions;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Amenity;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Reviews\ReviewIntegrity;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Restores a historical revision into the live record.
 *
 * The snapshot is authoritative for all content it captured (including
 * media references and structured relations). Publication lifecycle and
 * project construction progress are never restored. A successful restore
 * always appends a new revision so history is never rewritten.
 */
final class ContentRevisionRestorer
{
    public function __construct(
        private readonly ContentRevisionRecorder $recorder,
        private readonly MediaReferenceSynchronizer $media,
    ) {}

    public function restore(ContentRevision $revision, User $actor): Page|Project|Person|CompanyProfile
    {
        return DB::transaction(function () use ($revision, $actor): Page|Project|Person|CompanyProfile {
            /** @var Page|Project|Person|CompanyProfile|null $record */
            $record = $this->loadRevisionable($revision);

            if (! $record instanceof Page
                && ! $record instanceof Project
                && ! $record instanceof Person
                && ! $record instanceof CompanyProfile) {
                throw new RuntimeException('The content for this revision could not be found.');
            }

            if (method_exists($record, 'trashed') && $record->trashed()) {
                throw new RuntimeException('Restore the record from the trash before restoring a historical revision.');
            }

            $snapshot = $revision->snapshot;

            if (! is_array($snapshot)) {
                throw new RuntimeException('This revision snapshot is invalid.');
            }

            if (($snapshot['kind'] ?? null) === 'page' && $record instanceof Page) {
                $this->restorePage($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'project' && $record instanceof Project) {
                $this->restoreProject($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'person' && $record instanceof Person) {
                $this->restorePerson($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'company_profile' && $record instanceof CompanyProfile) {
                $this->restoreCompanyProfile($record, $snapshot, $actor);
            } else {
                throw new RuntimeException('This revision does not belong to a compatible record.');
            }

            $record->refresh();

            $this->recorder->record(
                $record,
                $actor,
                'Restored from revision #'.$revision->revision_number.'.',
                ContentRevision::ORIGIN_RESTORE,
            );

            // A restore of an already-published/scheduled record must not
            // leave unapproved live content. Roll everything back if the
            // restored content is not currently approved.
            if ($record instanceof Page) {
                $exposed = $record->status === PageStatus::Published
                    || $record->status === PageStatus::Scheduled;
                $key = $record->content_type === Page::CONTENT_TYPE_BLOCKS
                    ? Block::VALIDATION_KEY
                    : 'data.content';
            } elseif ($record instanceof Person) {
                $exposed = $record->isPublished() || $record->isScheduled();
                $key = 'data.name';
            } elseif ($record instanceof CompanyProfile) {
                $exposed = $record->isPublished() || $record->isScheduled();
                $key = 'data.publication_status';
            } else {
                $exposed = $record->publication_status === PublicationStatus::Published
                    || $record->publication_status === PublicationStatus::Scheduled;
                $key = 'data.content';
            }

            if ($exposed) {
                app(ReviewIntegrity::class)->assertPublishable($record, $key);
            }

            return $record;
        });
    }

    private function loadRevisionable(ContentRevision $revision): Page|Project|Person|CompanyProfile|null
    {
        $query = $revision->revisionable();

        if (in_array(SoftDeletes::class, class_uses_recursive($revision->revisionable_type), true)) {
            $query->withTrashed();
        }

        /** @var Page|Project|Person|CompanyProfile|null $record */
        $record = $query->lockForUpdate()->first();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreCompanyProfile(CompanyProfile $profile, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $ogImageId = data_get($snapshot, 'media.og_image.0');
        $ogImageId = is_numeric($ogImageId) ? (int) $ogImageId : null;

        if ($ogImageId !== null && ! Media::query()
            ->whereKey($ogImageId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists()) {
            $ogImageId = null;
        }

        $profile->forceFill([
            'eyebrow' => $fields['eyebrow'] ?? null,
            'heading' => $fields['heading'] ?? $profile->heading,
            'intro' => $fields['intro'] ?? $profile->intro,
            'about' => $fields['about'] ?? null,
            'history_intro' => $fields['history_intro'] ?? null,
            'milestones' => is_array($fields['milestones'] ?? null) ? array_values($fields['milestones']) : [],
            'mission' => $fields['mission'] ?? null,
            'vision' => $fields['vision'] ?? null,
            'values' => is_array($fields['values'] ?? null) ? array_values($fields['values']) : [],
            'founded_on' => $fields['founded_on'] ?? null,
            'commercial_operations_year' => $fields['commercial_operations_year'] ?? null,
            'public_company_since' => $fields['public_company_since'] ?? null,
            'head_office' => $fields['head_office'] ?? null,
            'registered_address' => $fields['registered_address'] ?? null,
            'meta_title' => data_get($snapshot, 'seo.meta_title'),
            'meta_description' => data_get($snapshot, 'seo.meta_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'og_image_media_id' => $ogImageId,
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePage(Page $page, array $snapshot, User $actor): void
    {
        $contentType = ($snapshot['content_type'] ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS
            ? Page::CONTENT_TYPE_BLOCKS
            : Page::CONTENT_TYPE_HTML;

        // A historical snapshot must never reclaim a path that now belongs
        // to the application (or to a module introduced after the snapshot).
        // The homepage keeps its fixed address for the same reason.
        $restoredSlug = $page->isHomepage()
            ? $page->slug
            : (string) ($snapshot['slug'] ?? $page->slug);

        if (! $page->isHomepage() && Page::isReservedSlug($restoredSlug)) {
            $restoredSlug = $page->slug;
        }

        $page->forceFill([
            'title' => $snapshot['title'] ?? $page->title,
            // The homepage address is an identity, not content: a historical
            // snapshot must never move the live homepage away from its slug.
            'slug' => $restoredSlug,
            'excerpt' => $snapshot['excerpt'] ?? null,
            'content' => $snapshot['content'] ?? null,
            'content_type' => $contentType,
            'content_version' => (int) ($snapshot['content_version'] ?? 1),
            'template' => $snapshot['template'] ?? null,
            'meta_title' => data_get($snapshot, 'seo.meta_title'),
            'meta_description' => data_get($snapshot, 'seo.meta_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'updated_by' => $actor->getKey(),
        ])->save();

        $blockRows = $contentType === Page::CONTENT_TYPE_BLOCKS
            ? $this->normalizePageBlocks($snapshot['blocks'] ?? [])
            : [];

        $this->syncPageBlocks($page, $blockRows, $actor);
        $this->syncPageMedia($page, $blockRows);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreProject(Project $project, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $categoryId = data_get($snapshot, 'category.id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        if ($categoryId !== null && ! ProjectCategory::query()->whereKey($categoryId)->exists()) {
            $categoryId = null;
        }

        $project->forceFill(array_merge($fields, [
            'category_id' => $categoryId,
            'seo_title' => data_get($snapshot, 'seo.seo_title'),
            'seo_description' => data_get($snapshot, 'seo.seo_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'updated_by' => $actor->getKey(),
        ]))->save();

        $amenityIds = collect($snapshot['amenities'] ?? [])
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $existingAmenityIds = $amenityIds === []
            ? []
            : Amenity::query()->whereIn('id', $amenityIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $project->amenities()->sync($existingAmenityIds);

        $media = is_array($snapshot['media'] ?? null) ? $snapshot['media'] : [];

        foreach (Project::mediaFields() as $field) {
            $ids = collect($media[$field] ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            // Restore the exact snapshotted reference set (including
            // description embeds) so the revision reconstructs faithfully.
            $this->media->sync($project, $field, $ids);
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePerson(Person $person, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $photoId = data_get($snapshot, 'media.photo.0');
        $photoId = is_numeric($photoId) ? (int) $photoId : null;

        if ($photoId !== null && ! Media::query()
            ->whereKey($photoId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists()) {
            $photoId = null;
        }

        $groupSlug = $fields['leadership_type'] ?? null;
        $groupId = is_string($groupSlug)
            ? LeadershipGroup::query()->where('slug', $groupSlug)->value('id')
            : null;

        $person->forceFill([
            'name' => $fields['name'] ?? $person->name,
            'position_title' => $fields['position_title'] ?? $person->position_title,
            // representing and credentials are tracked only when set (see
            // ContentSnapshotFactory::forPerson): an absent key means the
            // value was empty at snapshot time, so restore it to null.
            'representing' => array_key_exists('representing', $fields) ? $fields['representing'] : null,
            'credentials' => array_key_exists('credentials', $fields) ? $fields['credentials'] : null,
            'bio' => $fields['bio'] ?? null,
            'display_order' => (int) ($fields['display_order'] ?? $person->display_order),
            'photo_media_id' => $photoId,
            'updated_by' => $actor->getKey(),
        ])->save();

        // The snapshot carries only the PRIMARY team (under its old
        // leadership_type key). Restoring makes that team the primary
        // membership and clears the flag on the others; an unresolvable
        // slug leaves the current memberships untouched. An existing
        // membership keeps its designation — the snapshot never stored
        // one, so restoring must not erase it.
        if ($groupId !== null) {
            if (! $person->groups()->where('leadership_groups.id', $groupId)->exists()) {
                $person->groups()->attach($groupId, [
                    'designation' => null,
                    'display_order' => (int) $person->display_order,
                    'is_primary' => true,
                ]);
            }

            $person->groups()->newPivotQuery()
                ->where('person_id', $person->getKey())
                ->update(['is_primary' => false]);
            $person->groups()->newPivotQuery()
                ->where('person_id', $person->getKey())
                ->where('leadership_group_id', $groupId)
                ->update(['is_primary' => true]);
            $person->unsetRelation('groups');
        }
    }

    /**
     * @return array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, parent_uuid: string|null, design: array<string, mixed>|null}>
     */
    private function normalizePageBlocks(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $registry = app(BlockRegistry::class);
        $rows = [];

        foreach (array_values($blocks) as $index => $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['block_type'] ?? '');
            $config = is_array($block['config'] ?? null) ? $block['config'] : [];
            $design = is_array($block['design'] ?? null) ? $block['design'] : null;
            $definition = $registry->get($type);

            $rows[] = [
                'uuid' => is_string($block['uuid'] ?? null) && $block['uuid'] !== ''
                    ? $block['uuid']
                    : (string) Str::uuid(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => (int) ($block['schema_version'] ?? ($definition?->schemaVersion() ?? 1)),
                'config' => $config,
                'design' => $design,
                'label' => isset($block['label']) && is_string($block['label']) ? $block['label'] : null,
                'is_enabled' => (bool) ($block['is_enabled'] ?? true),
                'parent_uuid' => is_string($block['parent_uuid'] ?? null) && $block['parent_uuid'] !== ''
                    ? $block['parent_uuid']
                    : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, parent_uuid: string|null, design: array<string, mixed>|null}>  $rows
     */
    private function syncPageBlocks(Page $page, array $rows, User $actor): void
    {
        $existing = $page->blocks()->get()->keyBy('uuid');
        $kept = [];

        foreach ($rows as $row) {
            $current = $existing->get($row['uuid']);

            // Foreign-page UUID ownership: a block UUID belonging to another
            // page must never be reassigned through an upsert.
            if ($current === null && PageBlock::query()
                ->where('uuid', $row['uuid'])
                ->where('page_id', '!=', $page->id)
                ->exists()) {
                throw new RuntimeException(sprintf(
                    'Block [%s] belongs to another page and cannot be restored to this page.',
                    $row['uuid'],
                ));
            }

            PageBlock::query()->updateOrCreate(
                ['uuid' => $row['uuid'], 'page_id' => $page->id],
                [
                    'block_type' => $row['block_type'],
                    'sort_order' => $row['sort_order'],
                    'schema_version' => $row['schema_version'],
                    'config' => $row['config'],
                    'design' => $row['design'],
                    'label' => $row['label'],
                    'is_enabled' => $row['is_enabled'],
                    'parent_uuid' => $row['parent_uuid'],
                    'created_by' => $current?->created_by ?? $actor->id,
                    'updated_by' => $actor->id,
                ],
            );

            $kept[] = $row['uuid'];
        }

        $page->blocks()->whereNotIn('uuid', $kept)->delete();
        $page->unsetRelation('blocks');
    }

    /**
     * @param  array<int, array{block_type: string, config: array<string, mixed>}>  $blockRows
     */
    private function syncPageMedia(Page $page, array $blockRows): void
    {
        $htmlIds = $page->content_type === Page::CONTENT_TYPE_HTML
            && is_string($page->content)
            && trim($page->content) !== ''
            ? app(PageMediaReferenceExtractor::class)->extract($page->content)
            : [];

        $this->media->sync($page, PageMediaReferenceExtractor::REFERENCE_FIELD, $htmlIds);

        $blockIds = [];
        $registry = app(BlockRegistry::class);

        foreach ($blockRows as $row) {
            $definition = $registry->get($row['block_type']);

            if ($definition === null) {
                continue;
            }

            try {
                $blockIds = [...$blockIds, ...$definition->mediaIds((array) $row['config'])];
            } catch (\Throwable) {
                continue;
            }
        }

        $blockIds = array_values(array_unique(array_map('intval', $blockIds)));
        sort($blockIds);

        $this->media->sync($page, Block::MEDIA_REFERENCE_FIELD, $blockIds);
    }
}
