<?php

namespace App\Support\Pages;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deep-copy a page's design into a new Draft.
 *
 * Added in Phase 0 (CMS usability addendum, 2026-11-22): an admin must be
 * able to copy a page's design and edit the copy in the visual editor.
 * The copy is always a Draft with a new slug, so duplicating never
 * publishes anything and never changes the original page. Revisions,
 * reviews and publication events are NOT copied — the copy starts with a
 * fresh history.
 */
class PageDuplicator
{
    public function duplicate(Page $page, ?User $actor = null): Page
    {
        return DB::transaction(function () use ($page, $actor): Page {
            $copy = Page::query()->create([
                'title' => $page->title.' (Copy)',
                'slug' => $this->uniqueSlug($page->slug),
                'excerpt' => $page->excerpt,
                'content' => $page->content,
                'content_type' => $page->content_type,
                'content_version' => $page->content_version,
                'template' => $page->template,
                'status' => PageStatus::Draft,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'canonical_url' => null,
                'published_at' => null,
                'created_by' => $actor?->getKey(),
                'updated_by' => $actor?->getKey(),
            ]);

            $this->duplicateBlocks($page, $copy, $actor);

            return $copy->refresh();
        });
    }

    /**
     * @return array<string, string> old block uuid => new block uuid
     */
    private function duplicateBlocks(Page $page, Page $copy, ?User $actor): array
    {
        $uuidMap = [];
        $blocks = $page->blocks()->get();

        foreach ($blocks as $block) {
            $newUuid = (string) Str::uuid();

            PageBlock::query()->create([
                'uuid' => $newUuid,
                'page_id' => $copy->getKey(),
                'parent_uuid' => null,
                'block_type' => $block->block_type,
                'sort_order' => $block->sort_order,
                'schema_version' => $block->schema_version,
                'config' => $block->config,
                'design' => $block->design,
                'label' => $block->label,
                'is_enabled' => $block->is_enabled,
                'created_by' => $actor?->getKey(),
                'updated_by' => $actor?->getKey(),
            ]);

            $uuidMap[$block->uuid] = $newUuid;
        }

        foreach ($blocks as $block) {
            if ($block->parent_uuid === null) {
                continue;
            }

            PageBlock::query()
                ->where('uuid', $uuidMap[$block->uuid])
                ->update(['parent_uuid' => $uuidMap[$block->parent_uuid] ?? null]);
        }

        return $uuidMap;
    }

    private function uniqueSlug(string $originalSlug): string
    {
        $candidate = Str::slug($originalSlug).'-copy';
        $suffix = 2;

        while (
            Page::query()->where('slug', $candidate)->exists()
            || Page::isReservedSlug($candidate)
        ) {
            $candidate = Str::slug($originalSlug).'-copy-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
