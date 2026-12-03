<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Database\Seeder;

/**
 * Adds the Three Doors section to the homepage.
 *
 * Idempotent by block type: homepages that already have a `doors`
 * block are left alone, so re-running never duplicates the section
 * or overwrites an editor's work. The render order is owned by
 * HomepageSections (after Featured projects), not by sort_order —
 * the sort_order here only places the block after the featured
 * projects in the editor's list.
 */
class DoorsSectionSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->where('slug', Page::homeSlug())->first();

        if ($page === null) {
            return;
        }

        if ($page->blocks()->where('block_type', 'doors')->exists()) {
            return;
        }

        $sortOrder = (int) ($page->blocks()->where('block_type', 'project_grid')->value('sort_order') ?? 0) + 1;

        PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'doors',
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => [
                'note' => null,
            ],
            'label' => 'Three doors',
            'is_enabled' => true,
        ]);
    }
}
