<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Types\LandmarksBlock;
use App\Support\Blocks\Types\ReasonsBlock;
use App\Support\Blocks\Types\TrustBlock;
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
                    'eyebrow' => 'Selected Projects',
                    'heading' => 'Landmarks of Borak',
                    'limit' => 6,
                    'show_excerpt' => true,
                    'show_view_all' => true,
                    'view_all_label' => 'View all projects',
                    'view_all_url' => '/projects',
                ],
            ],
            [
                'block_type' => 'reasons',
                'label' => 'Three reasons',
                'config' => [
                    'eyebrow' => 'Three reasons to choose Borak',
                    'reasons' => ReasonsBlock::defaultReasons(),
                ],
            ],
            [
                'block_type' => 'trust',
                'label' => 'Trust & leadership',
                'config' => [
                    'eyebrow' => 'A place to live — to return year after year',
                    'items' => TrustBlock::defaultItems(),
                    'leader_person_id' => TrustBlock::founderManagingDirectorId(),
                    // No default quote or description (HASAN,
                    // 2026-12-13): empty renders nothing. The admin
                    // enters them.
                    'leader_quote' => null,
                    'leader_description' => null,
                    'leader_message' => null,
                ],
            ],
            // Landmarks (2026-12-06, HASAN): the Westin Dhaka and the
            // Unique Trade Centre as a full-bleed showcase directly
            // after Trust. Landmarks are for showing, not selling, so
            // neither carries a button by default.
            [
                'block_type' => 'landmarks',
                'label' => 'Landmarks',
                'config' => [
                    'landmarks' => LandmarksBlock::defaultLandmarks(),
                ],
            ],
            // Project map return (2026-12-06, HASAN): the Google Maps
            // section comes back on the homepage, directly before the
            // Final CTA. The registry order governs rendering, so the
            // appended sort order here does not matter — resolve()
            // picks the block by type. A homepage that already has a
            // project_map block (e.g. an editor's own) is left alone.
            [
                'block_type' => 'project_map',
                'label' => 'All project locations',
                'config' => [
                    'eyebrow' => 'Locations',
                    'heading' => 'Find our projects',
                    'intro' => null,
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

        // ERA restyle (2026-12-05): the Featured title becomes
        // "Landmarks of Borak". An existing block that still carries
        // the old seeded defaults gets the new defaults; a heading
        // the admin customised is left alone.
        $existing = $page->blocks()->where('block_type', 'project_grid')->first();

        if ($existing !== null) {
            $config = $existing->config ?? [];

            if (($config['heading'] ?? null) === 'Signature developments') {
                $config['heading'] = 'Landmarks of Borak';
            }

            if (($config['eyebrow'] ?? null) === 'Featured projects') {
                $config['eyebrow'] = 'Selected Projects';
            }

            if (($config['show_excerpt'] ?? null) === false) {
                $config['show_excerpt'] = true;
            }

            $existing->update(['config' => $config]);
        }

        // CMS-driven Reasons (2026-12-06): rows seeded before the
        // repeater carry only ['note' => null]. Give them the three
        // placeholder reasons; a block the admin already configured
        // (it has a 'reasons' key) is left alone. This also drops the
        // legacy 'note' key from the stored config.
        $reasonsBlock = $page->blocks()->where('block_type', 'reasons')->first();

        if ($reasonsBlock !== null) {
            $reasonsConfig = $reasonsBlock->config ?? [];

            if (! isset($reasonsConfig['reasons']) || ! is_array($reasonsConfig['reasons']) || $reasonsConfig['reasons'] === []) {
                $reasonsBlock->update([
                    'config' => [
                        'eyebrow' => 'Three reasons to choose Borak',
                        'reasons' => ReasonsBlock::defaultReasons(),
                    ],
                ]);
            }
        }

        // CMS-driven Trust (2026-12-06): rows seeded before the
        // repeater carry only ['note' => null]. Give them the four
        // trust items plus the Founder & Managing Director as the
        // featured leader; a block the admin already configured (it
        // has an 'items' key) is left alone. This also drops the
        // legacy 'note' key from the stored config. No sort-order
        // arithmetic is involved — only the stored config changes.
        // The leader quote + description start empty (HASAN,
        // 2026-12-13: no fallback copy) — the admin enters them.
        $trustBlock = $page->blocks()->where('block_type', 'trust')->first();

        if ($trustBlock !== null) {
            $trustConfig = $trustBlock->config ?? [];

            // Only a block that never had an items key (a legacy
            // ['note' => null] row) is backfilled. A block whose
            // items were deliberately emptied ('items' => []) is
            // left alone — re-seeding it would undo the admin's
            // choice (HASAN, 2026-12-13: empty renders nothing).
            if (! array_key_exists('items', $trustConfig) || ! is_array($trustConfig['items'])) {
                $trustBlock->update([
                    'config' => [
                        'eyebrow' => 'A place to live — to return year after year',
                        'items' => TrustBlock::defaultItems(),
                        'leader_person_id' => TrustBlock::founderManagingDirectorId(),
                        'leader_quote' => null,
                        'leader_description' => null,
                        'leader_message' => null,
                    ],
                ]);
            }
        }
    }
}
