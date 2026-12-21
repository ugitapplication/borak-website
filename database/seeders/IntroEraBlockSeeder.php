<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Types\IntroEraBlock;
use Illuminate\Database\Seeder;

/**
 * Adds the company intro block to the homepage.
 *
 * Content is copied from the legacy `company_intro` block on the
 * same page when one exists (looked up by type, never by id — ids
 * differ between machines), so the section starts with the exact
 * copy the editors already approved. The legacy block itself is NOT
 * touched — its row, blade and admin form stay until HASAN deletes
 * them. Sort is directly after the search block, so the admin list
 * reads like the page (Hero → Search → Company intro); `sort_order`
 * is unsigned, so the intro's own sort is clamped to 0 and nothing
 * is ever decremented.
 */
class IntroEraBlockSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->where('slug', Page::homeSlug())->first();

        if ($page === null) {
            return;
        }

        if ($page->blocks()->where('block_type', 'intro-era')->exists()) {
            return;
        }

        $legacy = $page->blocks()
            ->where('block_type', 'company_intro')
            ->orderBy('sort_order')
            ->first();

        $config = $legacy !== null && is_array($legacy->config) && $legacy->config !== []
            ? $legacy->config
            : (new IntroEraBlock)->defaultConfig();

        $searchSort = (int) ($page->blocks()
            ->where('block_type', 'property_search')
            ->min('sort_order') ?? 0);

        $sortOrder = max(0, $searchSort + 1);

        $page->blocks()
            ->where('sort_order', '>', $searchSort)
            ->increment('sort_order');

        PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'intro-era',
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => $config,
            'label' => 'Company introduction — ERA',
            'is_enabled' => true,
        ]);
    }
}
