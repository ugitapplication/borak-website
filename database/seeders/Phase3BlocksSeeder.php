<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Database\Seeder;

/**
 * Adds the Phase 3 (Find & Trust) homepage blocks for databases
 * seeded before Phase 3 (the HomepageSeeder only creates blocks for
 * a fresh homepage). Idempotent by block type: a homepage that
 * already has one of these blocks is left alone. The project_grid
 * block uses the featured source, so it starts showing projects
 * automatically once Sales publishes and flags them — on a database
 * with no published featured projects it honestly renders nothing.
 */
class Phase3BlocksSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->where('slug', Page::homeSlug())->first();

        if ($page === null) {
            return;
        }

        $blocks = [
            [
                'block_type' => 'project_grid',
                'label' => 'Featured projects',
                'config' => [
                    'source' => 'featured',
                    'eyebrow' => 'Featured projects',
                    'heading' => 'Signature developments',
                    'limit' => 6,
                    'show_excerpt' => false,
                    'show_view_all' => true,
                    'view_all_label' => 'View all projects',
                    'view_all_url' => '/projects',
                ],
            ],
            [
                'block_type' => 'reasons',
                'label' => 'Three reasons',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'trust',
                'label' => 'Trust & leadership',
                'config' => [
                    'note' => null,
                ],
            ],
            [
                'block_type' => 'quote-era',
                'label' => 'Quote & Who We Are',
                'config' => [
                    'portrait_media_id' => null,
                    'note' => null,
                ],
            ],
        ];

        $sortOrder = (int) ($page->blocks()->max('sort_order') ?? 0);

        foreach ($blocks as $block) {
            if ($page->blocks()->where('block_type', $block['block_type'])->exists()) {
                continue;
            }

            $sortOrder++;

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $block['block_type'],
                'sort_order' => $sortOrder,
                'schema_version' => 1,
                'config' => $block['config'],
                'label' => $block['label'],
                'is_enabled' => true,
            ]);
        }
    }
}
