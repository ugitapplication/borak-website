<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Database\Seeder;

/**
 * Adds the ERA pinned hero block to the homepage for databases seeded
 * before Phase 2 (the HomepageSeeder only creates blocks for a fresh
 * homepage). Idempotent by block type: a homepage that already has a
 * `hero-era` block is left alone, and the legacy Direction B `hero`
 * block stays in place as the registry fallback.
 */
class HeroEraBlockSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->where('slug', Page::homeSlug())->first();

        if ($page === null) {
            return;
        }

        if ($page->blocks()->where('block_type', 'hero-era')->exists()) {
            return;
        }

        // `sort_order` is an unsigned integer column: never compute a
        // negative value. When the lowest existing sort is 0 the hero
        // block takes 0 too (ties are fine — the registry, not the sort,
        // decides the render order).
        $sortOrder = max(0, (int) ($page->blocks()->min('sort_order') ?? 0) - 1);

        PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'hero-era',
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => [
                'background_media_id' => null,
                'note' => null,
            ],
            'label' => 'Homepage hero',
            'is_enabled' => true,
        ]);
    }
}
