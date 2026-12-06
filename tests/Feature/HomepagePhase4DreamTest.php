<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Amenity;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 4 (Dream): the Location horizontal scroll, the
 * Master Plan draggable aerial, the Amenities pinned tabs, the
 * Interior drag gallery and the Architecture pinned big type — in
 * the plan's user-first order, directly after Trust (the standalone
 * Quote section retired 2026-12-06). Content rules pinned here: the
 * Location path lists NO drive times or distances; the Amenities and
 * Interior copy is the reference template's placeholder wording; the
 * Architecture attribution is template wording, not a verified Borak
 * claim.
 */
class HomepagePhase4DreamTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_location_renders_places_and_path_with_no_times_or_distances(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-location', $html);
        $this->assertStringContainsString('The concept', $html);
        $this->assertStringContainsString('Banani', $html);
        $this->assertStringContainsString('Gulshan', $html);
        $this->assertStringContainsString('Baridhara', $html);
        $this->assertStringContainsString('Hazrat Shahjalal', $html);
        $this->assertStringContainsString('Hatirjheel', $html);
        $this->assertStringContainsString('From the airport to your address', $html);
        $this->assertStringContainsString('data-location-draw', $html);
        $this->assertStringContainsString('data-location-panel="path"', $html);
        $this->assertStringContainsString('location-era__path-list', $html);
        $this->assertStringContainsString('Hazrat Shahjalal', $html);
        $this->assertStringContainsString('Hatirjheel', $html);

        // No invented travel facts: no times, no distances, no
        // "drive" phrasing anywhere on the page.
        $this->assertStringNotContainsString('minutes away', $html);
        $this->assertStringNotContainsString('min drive', $html);
        $this->assertStringNotContainsString('drive time', $html);
        $this->assertStringNotContainsString('km away', $html);
    }

    public function test_location_hides_the_projects_panel_without_located_projects(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-location-panel="projects"', $html);
    }

    public function test_location_lists_located_projects(): void
    {
        Project::factory()->create([
            'name' => 'Borak Test Heights',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'project_status' => ProjectStatus::Ongoing,
            'latitude' => 23.7937,
            'longitude' => 90.4036,
        ]);

        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-location-panel="projects"', $html);
        $this->assertStringContainsString('Borak Test Heights', $html);
        $this->assertStringContainsString('Where our projects stand', $html);
    }

    public function test_masterplan_renders_draggable_aerial_and_cloud_marquees(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-masterplan', $html);
        $this->assertStringContainsString('Banani, Gulshan &amp; Baridhara', $html);
        $this->assertStringContainsString('Drag to see more', $html);
        $this->assertStringContainsString('masterplan-era__marquee', $html);
        $this->assertStringContainsString('images/masterplan-dhaka-aerial.jpg', $html);
    }

    public function test_amenities_render_all_five_placeholder_tabs(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-amenities', $html);
        $this->assertStringContainsString('Gated community', $html);
        $this->assertStringContainsString('Swimming pool', $html);
        $this->assertStringContainsString('Parking area', $html);
        $this->assertStringContainsString('Gym &amp; wellness', $html);
        $this->assertStringContainsString('Landscaping', $html);
        $this->assertStringContainsString('data-amenities-tab="0"', $html);
        $this->assertStringContainsString('data-amenities-tab="4"', $html);
        $this->assertStringContainsString('Book a call now', $html);
    }

    public function test_amenities_prefer_cms_rows_when_two_or_more_exist(): void
    {
        Amenity::factory()->create([
            'name' => 'Rooftop Garden',
            'description' => 'A garden above the city.',
            'is_active' => true,
            'display_order' => 1,
        ]);
        Amenity::factory()->create([
            'name' => 'Concierge',
            'description' => 'A staffed front desk, day and night.',
            'is_active' => true,
            'display_order' => 2,
        ]);

        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Rooftop Garden', $html);
        $this->assertStringContainsString('Concierge', $html);
        $this->assertStringNotContainsString('Gated community', $html);
        $this->assertStringNotContainsString('Swimming pool', $html);
    }

    public function test_interior_renders_parallax_pair_and_drag_gallery(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-interior', $html);
        $this->assertStringContainsString('The space to', $html);
        $this->assertStringContainsString('Live in', $html);
        $this->assertStringContainsString('data-interior-track', $html);
        $this->assertStringContainsString('images/interior-living-3.jpg', $html);
        $this->assertStringContainsString('images/interior-kitchen-1.jpg', $html);
        $this->assertStringContainsString('data-interior-prev', $html);
        $this->assertStringContainsString('data-interior-next', $html);
    }

    public function test_architecture_renders_big_type_quote_and_book_link(): void
    {
        $this->createHomepageWithPhase4();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-architecture', $html);
        $this->assertStringContainsString('ARCHITECTURE', $html);
        $this->assertStringContainsString('Contemporary lines, enduring materials', $html);
        $this->assertStringContainsString('balances clean contemporary lines', $html);
        $this->assertStringContainsString('Panel of World-Renowned', $html);
        $this->assertStringContainsString('images/architecture-biz-centre.jpg', $html);
        $this->assertStringContainsString('href="'.route('contact').'"', $html);
    }

    public function test_dream_sections_follow_trust_and_precede_the_doors(): void
    {
        $page = $this->createHomepageWithPhase4();

        $page->blocks()->create([
            'block_type' => 'doors',
            'sort_order' => 20,
            'schema_version' => 1,
            'config' => ['note' => null],
            'label' => 'doors',
            'is_enabled' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // The standalone Quote section retired 2026-12-06 — a
        // quote-era block row in the setup must never render, and the
        // Dream sections now follow Trust directly.
        $this->assertStringNotContainsString('data-quote-era', $html);

        $positions = [];
        foreach (['data-trust', 'data-location', 'data-masterplan', 'data-amenities', 'data-interior', 'data-architecture'] as $marker) {
            $positions[$marker] = strpos($html, $marker);
            $this->assertNotFalse($positions[$marker], "Missing section: {$marker}");
        }

        $this->assertLessThan($positions['data-location'], $positions['data-trust']);
        $this->assertLessThan($positions['data-masterplan'], $positions['data-location']);
        $this->assertLessThan($positions['data-amenities'], $positions['data-masterplan']);
        $this->assertLessThan($positions['data-interior'], $positions['data-amenities']);
        $this->assertLessThan($positions['data-architecture'], $positions['data-interior']);

        $doorsPosition = strpos($html, 'data-doors');
        $this->assertNotFalse($doorsPosition, 'Missing doors section');
        $this->assertLessThan($doorsPosition, $positions['data-architecture']);
    }

    private function createHomepageWithPhase4(): Page
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $blocks = [
            ['block_type' => 'hero-era', 'config' => ['background_media_id' => null, 'note' => null]],
            ['block_type' => 'property_search', 'config' => []],
            ['block_type' => 'project_grid', 'config' => [
                'source' => 'featured',
                'eyebrow' => 'Featured projects',
                'heading' => 'Signature developments',
                'limit' => 6,
                'show_excerpt' => false,
                'show_view_all' => true,
                'view_all_label' => 'View all projects',
                'view_all_url' => '/projects',
            ]],
            ['block_type' => 'reasons', 'config' => ['note' => null]],
            ['block_type' => 'trust', 'config' => ['note' => null]],
            ['block_type' => 'quote-era', 'config' => ['portrait_media_id' => null, 'note' => null]],
            ['block_type' => 'location', 'config' => ['note' => null]],
            ['block_type' => 'masterplan', 'config' => ['note' => null]],
            ['block_type' => 'amenities', 'config' => ['note' => null]],
            ['block_type' => 'interior', 'config' => ['note' => null]],
            ['block_type' => 'architecture', 'config' => ['note' => null]],
        ];

        foreach ($blocks as $sortOrder => $block) {
            $page->blocks()->create([
                'block_type' => $block['block_type'],
                'sort_order' => $sortOrder,
                'schema_version' => 1,
                'config' => $block['config'],
                'label' => $block['block_type'],
                'is_enabled' => true,
            ]);
        }

        return $page;
    }
}
