<?php

namespace App\Support\Documents;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Media\MediaReferenceSynchronizer;
use Illuminate\Support\Facades\DB;

/**
 * Persists Visual Editor block documents to page_blocks.
 *
 * Responsibilities:
 * - Upsert blocks by uuid with page-ownership check (foreign-page UUID
 *   reassignment is impossible).
 * - Delete blocks that are no longer in the document.
 * * Sync media references recursively through the block tree.
 * - Increment content_version on the page.
 * - All work runs inside the caller's transaction; failure rolls back
 *   cleanly with no partial document state.
 */
final class PageDocumentPersister
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly MediaReferenceSynchronizer $media,
    ) {}

    /**
     * Persist a validated block document for a page.
     *
     * Existing blocks whose uuid is absent from $rows are deleted. New and
     * existing blocks are upserted by uuid with a page-ownership check.
     * Media references are collected recursively (including nested children)
     * and synced.
     *
     * @param  list<array{uuid: string, parent_uuid?: string|null, block_type: string, sort_order?: int, schema_version?: int, config: array<string, mixed>, design?: array<string, mixed>|null, label?: string|null, is_enabled?: bool}>  $rows
     */
    public function persist(Page $page, array $rows, int $actorId): void
    {
        DB::transaction(function () use ($page, $rows, $actorId): void {
            $existing = $page->blocks()->get()->keyBy('uuid');
            $keptUuids = [];

            foreach ($rows as $row) {
                $uuid = $row['uuid'];
                $current = $existing->get($uuid);

                // Foreign-page UUID ownership: a block UUID belonging to
                // another page must never be reassigned through an upsert.
                if ($current === null && PageBlock::query()
                    ->where('uuid', $uuid)
                    ->where('page_id', '!=', $page->getKey())
                    ->exists()) {
                    throw new \RuntimeException(sprintf(
                        'Block [%s] belongs to another page and cannot be persisted to this page.',
                        $uuid,
                    ));
                }

                PageBlock::query()->updateOrCreate(
                    ['uuid' => $uuid, 'page_id' => $page->getKey()],
                    [
                        'block_type' => $row['block_type'],
                        'sort_order' => $row['sort_order'] ?? 0,
                        'schema_version' => $row['schema_version'] ?? 1,
                        'config' => $row['config'],
                        'design' => $row['design'] ?? null,
                        'label' => $row['label'] ?? null,
                        'is_enabled' => $row['is_enabled'] ?? true,
                        'parent_uuid' => $row['parent_uuid'] ?? null,
                        'created_by' => $current?->created_by ?? $actorId,
                        'updated_by' => $actorId,
                    ],
                );

                $keptUuids[] = $uuid;
            }

            $page->blocks()->whereNotIn('uuid', $keptUuids)->delete();

            $this->syncMedia($page, $rows);

            $page->increment('content_version');
            $page->unsetRelation('blocks');
        });
    }

    /**
     * Collect media IDs from all blocks (recursively, including nested
     * children) and sync via MediaReferenceSynchronizer.
     *
     * @param  list<array{config: array<string, mixed>, design?: array<string, mixed>|null}>  $rows
     */
    private function syncMedia(Page $page, array $rows): void
    {
        $blockIds = [];
        $registry = $this->registry;

        foreach ($rows as $row) {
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
