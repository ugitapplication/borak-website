<?php

namespace App\Support\Revisions;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Amenity;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Reviews\ReviewIntegrity;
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

    public function restore(ContentRevision $revision, User $actor): Page|Project
    {
        return DB::transaction(function () use ($revision, $actor): Page|Project {
            /** @var Page|Project|null $record */
            $record = $revision->revisionable()
                ->lockForUpdate()
                ->withTrashed()
                ->first();

            if (! $record instanceof Page && ! $record instanceof Project) {
                throw new RuntimeException('The content for this revision could not be found.');
            }

            if ($record->trashed()) {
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

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePage(Page $page, array $snapshot, User $actor): void
    {
        $contentType = ($snapshot['content_type'] ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS
            ? Page::CONTENT_TYPE_BLOCKS
            : Page::CONTENT_TYPE_HTML;

        $page->forceFill([
            'title' => $snapshot['title'] ?? $page->title,
            'slug' => $snapshot['slug'] ?? $page->slug,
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
     * @return array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool}>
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
            $definition = $registry->get($type);

            $rows[] = [
                'uuid' => is_string($block['uuid'] ?? null) && $block['uuid'] !== ''
                    ? $block['uuid']
                    : (string) Str::uuid(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => (int) ($block['schema_version'] ?? ($definition?->schemaVersion() ?? 1)),
                'config' => $config,
                'label' => isset($block['label']) && is_string($block['label']) ? $block['label'] : null,
                'is_enabled' => (bool) ($block['is_enabled'] ?? true),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool}>  $rows
     */
    private function syncPageBlocks(Page $page, array $rows, User $actor): void
    {
        $existing = $page->blocks()->get()->keyBy('uuid');
        $kept = [];

        foreach ($rows as $row) {
            $current = $existing->get($row['uuid']);

            PageBlock::query()->updateOrCreate(
                ['uuid' => $row['uuid']],
                [
                    'page_id' => $page->id,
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
