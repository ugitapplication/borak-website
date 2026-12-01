<?php

namespace Tests\Feature\Pages;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression coverage for the About anchors migration
 * (2026_12_01_051302): the header mega menu links to the About page's
 * sections by anchor, so the blocks already stored in the database need
 * the same anchor ids the seeder sets for fresh installs. The migration
 * must fill only empty anchors — an editor-chosen anchor is never
 * overwritten — and a second run must change nothing.
 */
class AboutAnchorsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_fills_missing_anchors_and_keeps_editor_chosen_ones(): void
    {
        $page = Page::factory()->create(['slug' => 'about-us']);

        $values = PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'feature_list',
            'sort_order' => 1,
            'schema_version' => 1,
            'config' => ['heading' => 'We value you more than anything else'],
            'label' => 'Our Values',
            'is_enabled' => true,
        ]);

        $charter = PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'editorial',
            'sort_order' => 2,
            'schema_version' => 1,
            'config' => ['heading' => 'The Charter of the Unique Group', 'anchor_id' => 'our-charter'],
            'label' => 'Company Charter',
            'is_enabled' => true,
        ]);

        $this->runMigration();
        $this->runMigration();

        $this->assertSame(
            'core-values',
            $this->anchorOf($values),
        );
        $this->assertSame(
            'our-charter',
            $this->anchorOf($charter),
        );
    }

    public function test_migration_is_a_no_op_without_the_about_page(): void
    {
        $this->runMigration();

        $this->assertDatabaseCount('page_blocks', 0);
    }

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_01_051302_add_anchors_to_about_page_blocks.php');

        $migration->up();
    }

    private function anchorOf(PageBlock $block): ?string
    {
        $config = DB::table('page_blocks')->where('id', $block->getKey())->value('config');

        $decoded = is_string($config) ? json_decode($config, true) : (array) $config;

        return $decoded['anchor_id'] ?? null;
    }
}
