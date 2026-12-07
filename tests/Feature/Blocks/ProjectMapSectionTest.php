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
        // ERA restyle: cream section; the location list is a hidden
        // fallback only, never a visible list of every project.
        $response->assertSee('bg-era-cream', false);
        $response->assertDontSee('data-map-fly-to');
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
        // The location list stays in the page as the no-map fallback,
        // hidden until the map engine fails.
        $response->assertSee('id="project-map-fallback-', false);
        $response->assertSee('hidden class="pb-16 md:pb-24"', false);
        $response->assertSeeText('View on Google Maps');
        $response->assertSee('https://maps.app.goo.gl/example', false);
        $response->assertDontSee('data-map-fly-to');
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
