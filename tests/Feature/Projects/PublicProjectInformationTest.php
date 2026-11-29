<?php

namespace Tests\Feature\Projects;

use App\Models\Amenity;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_facts_render_structured_values(): void
    {
        Project::factory()->published()->create([
            'slug' => 'facts-project',
            'name' => 'Facts Project',
            'floor_count' => 37,
            'total_units' => 214,
            'parking_spaces' => 96,
            'land_area_value' => 12.75,
            'land_area_unit' => 'katha',
            'construction_started_at' => '2024-03-01',
            'expected_completion_at' => '2026-12-01',
            'actual_completion_at' => null,
        ]);

        $this->get('/projects/facts-project')
            ->assertOk()
            ->assertSee('Project overview')
            ->assertSee('Floors')
            ->assertSee('37')
            ->assertSee('Total units')
            ->assertSee('214')
            ->assertSee('Parking spaces')
            ->assertSee('96')
            ->assertSee('Land area')
            ->assertSee('12.75 Katha')
            ->assertSee('Construction started')
            ->assertSee('Mar 2024')
            ->assertSee('Expected completion')
            ->assertSee('Dec 2026')
            ->assertDontSee('Actual completion');
    }

    public function test_empty_project_fields_are_not_rendered(): void
    {
        Project::factory()->published()->create([
            'slug' => 'sparse-project',
            'name' => 'Sparse Project',
            'address' => null,
            'area' => null,
            'city' => null,
            'postal_code' => null,
            'land_area_value' => null,
            'land_area_unit' => null,
            'building_count' => null,
            'floor_count' => null,
            'floor_label' => null,
            'basement_count' => null,
            'total_units' => null,
            'parking_info' => null,
            'parking_spaces' => null,
            'architect' => null,
            'rajuk_approval_ref' => null,
            'construction_started_at' => null,
            'expected_completion_at' => null,
            'actual_completion_at' => null,
        ]);

        $this->get('/projects/sparse-project')
            ->assertOk()
            ->assertSee('Sparse Project')
            ->assertDontSee('Land area')
            ->assertDontSee('Total floors')
            ->assertDontSee('Total units')
            ->assertDontSee('Parking spaces')
            ->assertDontSee('Basement floors')
            ->assertDontSee('Architect')
            ->assertDontSee('RAJUK approval')
            ->assertDontSee('Expected completion')
            ->assertDontSee('project-location-heading');
    }

    public function test_the_structured_address_is_rendered(): void
    {
        Project::factory()->published()->create([
            'slug' => 'located-project',
            'address' => '12 Road 5',
            'area' => 'Dhanmondi',
            'city' => 'Dhaka',
            'postal_code' => '1205',
        ]);

        $this->get('/projects/located-project')
            ->assertOk()
            ->assertSee('Location')
            ->assertSee('12 Road 5')
            ->assertSee('Dhanmondi, Dhaka, 1205');
    }

    public function test_grouped_specifications_are_rendered_in_order(): void
    {
        Project::factory()->published()->create([
            'slug' => 'specified-project',
            'specifications' => [
                [
                    'group' => 'General',
                    'items' => [
                        ['label' => 'Architect', 'value' => 'XYZ Architects'],
                        ['label' => 'Structural engineer', 'value' => 'ABC Engineering'],
                    ],
                ],
                [
                    'group' => 'Building systems',
                    'items' => [
                        ['label' => 'Lift count', 'value' => '3'],
                    ],
                ],
            ],
        ]);

        $this->get('/projects/specified-project')
            ->assertOk()
            ->assertSee('Specifications')
            ->assertSeeInOrder([
                'General',
                'Architect',
                'XYZ Architects',
                'Structural engineer',
                'ABC Engineering',
                'Building systems',
                'Lift count',
                '3',
            ]);
    }

    public function test_malformed_stored_specifications_do_not_break_the_page(): void
    {
        Project::factory()->published()->create([
            'slug' => 'broken-specifications',
            'specifications' => ['unexpected', ['group' => '', 'items' => 'nope']],
        ]);

        $this->get('/projects/broken-specifications')
            ->assertOk()
            ->assertDontSee('unexpected')
            ->assertDontSee('Specifications');
    }

    public function test_only_active_assigned_amenities_are_rendered_with_icons(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'amenity-project']);

        $pool = Amenity::factory()->create([
            'name' => 'Swimming Pool',
            'description' => 'Outdoor pool',
            'icon' => 'pool',
            'display_order' => 1,
        ]);
        $parking = Amenity::factory()->create([
            'name' => 'Covered Parking',
            'description' => null,
            'icon' => 'parking',
            'display_order' => 2,
        ]);
        $inactive = Amenity::factory()->inactive()->create([
            'name' => 'Hidden Sauna',
            'icon' => 'gym',
            'display_order' => 3,
        ]);
        $unassigned = Amenity::factory()->create(['name' => 'Unassigned Court']);

        $project->amenities()->attach([$pool->getKey(), $parking->getKey(), $inactive->getKey()]);

        $this->get('/projects/amenity-project')
            ->assertOk()
            ->assertSee('Amenities')
            ->assertSeeInOrder(['Swimming Pool', 'Outdoor pool', 'Covered Parking'])
            ->assertSee('viewBox="0 0 24 24"', false)
            ->assertDontSee('Hidden Sauna')
            ->assertDontSee('Unassigned Court');
    }

    public function test_an_unknown_stored_icon_is_not_rendered(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'icon-project']);

        $amenity = Amenity::factory()->create([
            'name' => 'Rooftop Terrace',
            'icon' => 'made-up-icon',
        ]);

        $project->amenities()->attach($amenity);

        // The stored icon name must not leak into the page. (An earlier
        // assertion also banned the 24x24 viewBox outright, but the site
        // header's own icons use it, so that check could never pass.)
        $this->get('/projects/icon-project')
            ->assertOk()
            ->assertSee('Rooftop Terrace')
            ->assertDontSee('made-up-icon');
    }

    public function test_draft_projects_with_structured_information_stay_private(): void
    {
        Project::factory()->create([
            'slug' => 'private-structured',
            'postal_code' => '1205',
            'specifications' => [['group' => 'General', 'items' => [['label' => 'Architect', 'value' => 'XYZ']]]],
        ]);

        $this->get('/projects/private-structured')->assertNotFound();
    }
}
