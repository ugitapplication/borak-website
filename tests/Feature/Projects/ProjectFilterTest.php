<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_filter_shows_only_projects_in_that_area(): void
    {
        Project::factory()->published()->create(['name' => 'Dhanmondi Tower', 'area' => 'Dhanmondi']);
        Project::factory()->published()->create(['name' => 'Uttara Tower', 'area' => 'Uttara']);

        $this->get('/projects?location=Dhanmondi')
            ->assertOk()
            ->assertSee('Dhanmondi Tower')
            ->assertDontSee('Uttara Tower');
    }

    public function test_unknown_location_returns_not_found(): void
    {
        Project::factory()->published()->create(['area' => 'Dhanmondi']);

        $this->get('/projects?location=Nowhere')->assertNotFound();
    }

    public function test_size_filter_uses_land_area_in_katha(): void
    {
        Project::factory()->published()->create([
            'name' => 'Small Plot',
            'land_area_value' => 3600,
            'land_area_unit' => LandAreaUnit::Sqft, // 5 katha
        ]);
        Project::factory()->published()->create([
            'name' => 'Large Plot',
            'land_area_value' => 21600,
            'land_area_unit' => LandAreaUnit::Sqft, // 30 katha
        ]);

        $this->get('/projects?size=small')
            ->assertOk()
            ->assertSee('Small Plot')
            ->assertDontSee('Large Plot');

        $this->get('/projects?size=large')
            ->assertOk()
            ->assertSee('Large Plot')
            ->assertDontSee('Small Plot');
    }

    public function test_status_filter_shows_only_that_status(): void
    {
        Project::factory()->published()->create(['name' => 'Ongoing One', 'project_status' => ProjectStatus::Ongoing]);
        Project::factory()->published()->create(['name' => 'Completed One', 'project_status' => ProjectStatus::Completed]);

        $this->get('/projects?status=ongoing')
            ->assertOk()
            ->assertSee('Ongoing One')
            ->assertDontSee('Completed One');
    }

    public function test_search_matches_name_address_and_area(): void
    {
        Project::factory()->published()->create(['name' => 'Borak Sunrise', 'address' => '12 Lake Road', 'area' => 'Banani']);
        Project::factory()->published()->create(['name' => 'Other Tower', 'address' => '9 Hill Street', 'area' => 'Mirpur']);

        $this->get('/projects?search=Sunrise')->assertOk()->assertSee('Borak Sunrise')->assertDontSee('Other Tower');
        $this->get('/projects?search=Lake%20Road')->assertOk()->assertSee('Borak Sunrise')->assertDontSee('Other Tower');
        $this->get('/projects?search=Banani')->assertOk()->assertSee('Borak Sunrise')->assertDontSee('Other Tower');
    }

    public function test_filters_combine(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        Project::factory()->published()->create([
            'name' => 'Match',
            'category_id' => $category->getKey(),
            'area' => 'Dhanmondi',
            'project_status' => ProjectStatus::Ongoing,
        ]);
        Project::factory()->published()->create([
            'name' => 'Wrong Area',
            'category_id' => $category->getKey(),
            'area' => 'Uttara',
            'project_status' => ProjectStatus::Ongoing,
        ]);
        Project::factory()->published()->create([
            'name' => 'Wrong Status',
            'category_id' => $category->getKey(),
            'area' => 'Dhanmondi',
            'project_status' => ProjectStatus::Completed,
        ]);

        $this->get('/projects?category=residential&location=Dhanmondi&status=ongoing')
            ->assertOk()
            ->assertSee('Match')
            ->assertDontSee('Wrong Area')
            ->assertDontSee('Wrong Status');
    }

    public function test_unknown_size_status_and_sort_values_are_ignored(): void
    {
        Project::factory()->published()->create(['name' => 'Visible Tower']);

        $this->get('/projects?size=huge&status=bogus&sort=bogus')
            ->assertOk()
            ->assertSee('Visible Tower');
    }

    public function test_empty_result_state_is_helpful_when_filters_match_nothing(): void
    {
        Project::factory()->published()->create(['name' => 'Dhanmondi Tower', 'area' => 'Dhanmondi']);

        $this->get('/projects?location=Uttara')
            ->assertOk()
            ->assertSee('No projects match these filters')
            ->assertSee('View all projects');
    }

    public function test_sort_by_size_orders_by_land_area_in_katha(): void
    {
        Project::factory()->published()->create([
            'name' => 'Big Plot',
            'land_area_value' => 30,
            'land_area_unit' => LandAreaUnit::Katha,
            'display_order' => 1,
        ]);
        Project::factory()->published()->create([
            'name' => 'Small Plot',
            'land_area_value' => 5,
            'land_area_unit' => LandAreaUnit::Katha,
            'display_order' => 2,
        ]);

        $this->get('/projects?sort=size')
            ->assertOk()
            ->assertSeeInOrder(['Big Plot', 'Small Plot']);
    }

    public function test_sort_by_status_orders_ongoing_before_upcoming_before_completed(): void
    {
        Project::factory()->published()->create(['name' => 'Completed One', 'project_status' => ProjectStatus::Completed]);
        Project::factory()->published()->create(['name' => 'Upcoming One', 'project_status' => ProjectStatus::Upcoming]);
        Project::factory()->published()->create(['name' => 'Ongoing One', 'project_status' => ProjectStatus::Ongoing]);

        $this->get('/projects?sort=status')
            ->assertOk()
            ->assertSeeInOrder(['Ongoing One', 'Upcoming One', 'Completed One']);
    }
}
