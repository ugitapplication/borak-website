<?php

namespace Tests\Feature\Blocks;

use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMapSectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeMapPage(): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        $page->blocks()->create([
            'block_type' => 'project_map',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Locations',
                'heading' => 'Where our projects stand',
                'intro' => null,
            ],
            'label' => 'Project locations',
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    public function test_with_an_api_key_the_section_renders_the_map_and_its_markers(): void
    {
        SiteSetting::factory()->create(['google_maps_api_key' => 'test-browser-key']);
        $page = $this->makeMapPage();
        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'latitude' => 23.7937,
            'longitude' => 90.4066,
            'area' => 'Banani',
            'city' => 'Dhaka',
        ]);
        // Not on the map: a draft, and a published project with no pin.
        Project::factory()->create(['name' => 'Draft Tower', 'latitude' => 23.8, 'longitude' => 90.4]);
        Project::factory()->published()->create(['name' => 'Unlocated Heights']);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Where our projects stand');
        $response->assertSee('project-map-data-', false);
        $response->assertSee('Borak Mehnur', false);
        $response->assertSee('23.7937', false);
        $response->assertSee('maps.googleapis.com/maps/api/js?key=test-browser-key', false);
        // A rejected or unreachable Google map falls back to the
        // OpenStreetMap engine rather than degrading to the list.
        $response->assertSee('gm_authFailure', false);
        $response->assertSee('vendor/leaflet/leaflet.js', false);
        $response->assertDontSee('Draft Tower');
        $response->assertDontSee('Unlocated Heights');
        // The Locations list is part of the section: its row flies the
        // map to the pin.
        $response->assertSee('data-map-fly-to="0"', false);
        $response->assertSee('bg-era-cream', false);
    }

    public function test_without_an_api_key_the_section_uses_the_openstreetmap_engine(): void
    {
        SiteSetting::factory()->empty()->create();
        $page = $this->makeMapPage();
        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'latitude' => 23.7937,
            'longitude' => 90.4066,
            'google_maps_url' => 'https://maps.app.goo.gl/example',
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        // The Leaflet engine loads from the site's own assets and the
        // markers ride along as JSON; no Google script is requested.
        $response->assertSee('vendor/leaflet/leaflet.js', false);
        $response->assertSee('tile.openstreetmap.org', false);
        $response->assertSee('Borak Mehnur', false);
        $response->assertDontSee('maps.googleapis.com');
        // The Locations list is always visible now, not a hidden
        // no-map fallback: every row carries its fly-to index.
        $response->assertSeeText('View on Google Maps');
        $response->assertSee('https://maps.app.goo.gl/example', false);
        $response->assertSee('data-map-fly-to="0"', false);
    }

    public function test_the_location_list_shows_every_located_project_with_its_own_row(): void
    {
        SiteSetting::factory()->empty()->create();
        $page = $this->makeMapPage();
        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'latitude' => 23.7937,
            'longitude' => 90.4066,
            'area' => 'Banani',
            'city' => 'Dhaka',
        ]);
        Project::factory()->published()->create([
            'name' => 'Borak Park Valley',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'area' => 'Baridhara',
            'city' => 'Dhaka',
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSee('data-map-fly-to="0"', false);
        $response->assertSee('data-map-fly-to="1"', false);
        $response->assertSeeText('Borak Mehnur');
        $response->assertSeeText('Borak Park Valley');
        $response->assertSeeText('View project');
        // ERA restyle: cream section, Gloock display heading.
        $response->assertSee('bg-era-cream', false);
        $response->assertSee('font-display', false);
    }

    public function test_the_section_renders_nothing_when_no_project_has_coordinates(): void
    {
        SiteSetting::factory()->create(['google_maps_api_key' => 'test-browser-key']);
        $page = $this->makeMapPage();
        Project::factory()->published()->create(['name' => 'Unlocated Heights']);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSeeText('Where our projects stand');
    }

    public function test_saving_a_project_with_a_maps_link_fills_empty_coordinates(): void
    {
        $project = Project::factory()->create([
            'latitude' => null,
            'longitude' => null,
            'google_maps_url' => 'https://www.google.com/maps/place/Borak+Mehnur/@23.7937,90.4066,17z',
        ]);

        $this->assertSame('23.7937000', (string) $project->fresh()->latitude);
        $this->assertSame('90.4066000', (string) $project->fresh()->longitude);
    }

    public function test_typed_coordinates_are_never_overwritten_by_a_link(): void
    {
        $project = Project::factory()->create([
            'latitude' => 23.1111,
            'longitude' => 90.1111,
            'google_maps_url' => 'https://www.google.com/maps/@23.7937,90.4066,17z',
        ]);

        $this->assertSame('23.1111000', (string) $project->fresh()->latitude);
        $this->assertSame('90.1111000', (string) $project->fresh()->longitude);
    }
}
