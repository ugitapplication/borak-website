<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Types\DoorsBlock;
use Illuminate\Database\Seeder;

/**
 * Adds the Partners & Buyers section to the homepage.
 *
 * Idempotent by block type: homepages that already have a `doors`
 * block are left alone, so re-running never duplicates the section
 * or overwrites an editor's work. Homepages whose doors block still
 * carries the old `note`-only config render the new defaults anyway
 * (the renderer merges DoorsBlock::defaultConfig()), so no backfill
 * of existing rows is needed. The render order is owned by
 * HomepageSections (after Architecture), not by sort_order — the
 * sort_order here only places the block after the architecture
 * block in the editor's list.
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

        $sortOrder = (int) ($page->blocks()->where('block_type', 'architecture')->value('sort_order') ?? 0) + 1;

        PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'doors',
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => array_merge([
                'eyebrow' => DoorsBlock::defaultEyebrow(),
                'headline' => DoorsBlock::defaultHeadline(),
                'note' => null,
            ], DoorsBlock::defaultPanels()),
            'label' => 'Partners & Buyers',
            'is_enabled' => true,
        ]);
    }
}
