<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use Database\Seeders\NavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationSeederIdempotencyTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
        $this->seed(NavigationSeeder::class);
    }

    public function test_admin_disable_survives_reseed(): void
    {
        $ipo = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('url', '/investors/ipo')
            ->firstOrFail();

        $ipo->update(['is_active' => false]);

        $this->seed(NavigationSeeder::class);

        $this->assertFalse($ipo->fresh()->is_active);
    }

    public function test_admin_reorder_survives_reseed(): void
    {
        $careers = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('label', 'Careers')
            ->whereNull('parent_id')
            ->firstOrFail();

        $careers->update(['sort_order' => 5]);

        $this->seed(NavigationSeeder::class);

        $this->assertSame(5, $careers->fresh()->sort_order);
    }

    public function test_admin_rename_of_a_keyed_row_does_not_duplicate_on_reseed(): void
    {
        $before = NavigationItem::query()->count();

        $investors = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('key', 'investors')
            ->whereNull('parent_id')
            ->firstOrFail();

        $investors->update(['label' => 'Investor Hub']);

        $this->seed(NavigationSeeder::class);

        $this->assertSame($before, NavigationItem::query()->count());
        $this->assertSame(0, NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('label', 'Investors')
            ->whereNull('parent_id')
            ->count());
        $this->assertSame('Investor Hub', NavigationItem::query()
            ->where('key', 'investors')
            ->firstOrFail()
            ->label);
    }

    public function test_reseed_adds_a_missing_keyed_row(): void
    {
        $before = NavigationItem::query()->count();

        NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('key', 'projects')
            ->delete();

        $this->assertSame($before - 1, NavigationItem::query()->count());

        $this->seed(NavigationSeeder::class);

        $this->assertSame($before, NavigationItem::query()->count());

        $projects = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('key', 'projects')
            ->firstOrFail();

        $this->assertSame('Projects', $projects->label);
        $this->assertSame('/projects', $projects->url);
    }

    public function test_reseed_never_deletes_an_admin_added_row(): void
    {
        NavigationItem::factory()->create([
            'label' => 'Home',
            'key' => null,
            'page_id' => null,
            'url' => '/',
            'sort_order' => 1,
        ]);

        $before = NavigationItem::query()->count();

        $this->seed(NavigationSeeder::class);

        $this->assertSame($before, NavigationItem::query()->count());
        $this->assertDatabaseHas('navigation_items', [
            'label' => 'Home',
            'url' => '/',
            'location' => NavigationItem::LOCATION_HEADER,
        ]);
    }
}
