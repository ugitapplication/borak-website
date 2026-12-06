<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use Database\Seeders\HeroEraBlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * The hero-era seeder must never write a negative `sort_order`:
 * `page_blocks.sort_order` is an unsigned integer column, so MySQL
 * rejects -1 with error 1264 while SQLite silently accepts it — the
 * bug shipped because the run database is SQLite and the tests never
 * ran against MySQL.
 */
class HeroEraBlockSeederTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_seeder_clamps_to_zero_when_the_lowest_sort_is_zero(): void
    {
        $page = $this->createHomepageWithLegacyHeroAtSortZero();

        $this->seed(HeroEraBlockSeeder::class);

        $heroEra = $page->blocks()->where('block_type', 'hero-era')->first();

        $this->assertNotNull($heroEra);
        $this->assertGreaterThanOrEqual(0, $heroEra->sort_order);
        $this->assertSame(0, $heroEra->sort_order);
    }

    public function test_seeder_places_the_hero_before_a_higher_lowest_sort(): void
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $page->blocks()->create([
            'block_type' => 'hero',
            'sort_order' => 5,
            'schema_version' => 1,
            'config' => [],
            'label' => 'hero',
            'is_enabled' => true,
        ]);

        $this->seed(HeroEraBlockSeeder::class);

        $heroEra = $page->blocks()->where('block_type', 'hero-era')->first();

        $this->assertNotNull($heroEra);
        $this->assertSame(4, $heroEra->sort_order);
    }

    public function test_seeder_is_idempotent(): void
    {
        $page = $this->createHomepageWithLegacyHeroAtSortZero();

        $this->seed(HeroEraBlockSeeder::class);
        $this->seed(HeroEraBlockSeeder::class);

        $this->assertSame(1, $page->blocks()->where('block_type', 'hero-era')->count());
    }

    private function createHomepageWithLegacyHeroAtSortZero(): Page
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        // Mirrors a real seeded homepage: the lowest sort is 0, so the
        // old `min(sort_order) - 1` computed -1 and MySQL refused it.
        $page->blocks()->create([
            'block_type' => 'hero',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [],
            'label' => 'hero',
            'is_enabled' => true,
        ]);

        return $page;
    }
}
