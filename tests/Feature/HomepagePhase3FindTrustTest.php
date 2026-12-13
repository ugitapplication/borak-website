<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 3 (Find & Trust): the search strip, Featured projects
 * with category filter chips, the Three Reasons pinned slider, and the
 * Trust accordion + single leader — in the plan's user-first order,
 * directly after the hero. The standalone Quote section retired
 * 2026-12-06 (it duplicated the Trust leader); its premium dark-navy
 * design now lives in the Trust leader, with the quote + description
 * as CMS-driven fields that render only when filled — never a
 * default, never "Do good and do well". Content rules pinned here:
 * the RAJUK item makes no blanket company claim, and the leader
 * never renders a person's stored quote (see HomepageTrustCmsTest
 * for the leader coverage).
 */
class HomepagePhase3FindTrustTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_search_strip_renders_slim_with_the_existing_behaviour(): void
    {
        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        // Flat-topped since 2026-12-05: the arched panel read as a
        // fixed white dome, so the arch went — the intro dome below
        // carries the ERA arch alone.
        $this->assertStringNotContainsString('hero-era-arch', $html);
        $this->assertStringContainsString('role="search"', $html);
        $this->assertStringContainsString('action="'.route('projects.index').'"', $html);
        $this->assertStringContainsString('name="search"', $html);
        $this->assertStringContainsString('Find your home', $html);
        $this->assertStringNotContainsString('search-dark-glass', $html);
    }

    public function test_featured_renders_without_filter_chips(): void
    {
        $residential = ProjectCategory::factory()->create(['name' => 'Residential', 'slug' => 'residential']);
        $commercial = ProjectCategory::factory()->create(['name' => 'Commercial', 'slug' => 'commercial']);
        ProjectCategory::factory()->create(['name' => 'Hospitality', 'slug' => 'hospitality']);

        $home = Project::factory()->create([
            'name' => 'Borak Test Residence',
            'category_id' => $residential->getKey(),
            'area' => 'Baridhara',
            'city' => 'Dhaka',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'project_status' => ProjectStatus::Ongoing,
            'is_featured' => true,
        ]);
        $office = Project::factory()->create([
            'name' => 'Borak Test Tower',
            'category_id' => $commercial->getKey(),
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'project_status' => ProjectStatus::Ongoing,
            'is_featured' => true,
        ]);
        Project::factory()->create([
            'name' => 'Borak Draft Residence',
            'category_id' => $residential->getKey(),
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
            'is_featured' => true,
        ]);

        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        // ERA restyle (2026-12-05): filtering belongs to the projects
        // listing page — the Featured section carries no chips and no
        // filter empty state.
        $this->assertStringNotContainsString('data-featured-filter=', $html);
        $this->assertStringNotContainsString('data-featured-filters', $html);
        $this->assertStringNotContainsString('data-featured-empty', $html);

        // Cards carry their category; only published projects render.
        $this->assertStringContainsString('data-category="residential"', $html);
        $this->assertStringContainsString('data-category="commercial"', $html);
        $this->assertStringContainsString('Borak Test Residence', $html);
        $this->assertStringContainsString('Borak Test Tower', $html);
        $this->assertStringNotContainsString('Borak Draft Residence', $html);

        // The card meta reads like the template's editorial line: the
        // address in small caps, the status as an outlined pill (the
        // old dot is gone), and a visible View project link.
        $this->assertStringContainsString('Baridhara, Dhaka', $html);
        $this->assertStringContainsString('Ongoing', $html);
        $this->assertStringNotContainsString('h-1.5 w-1.5 rounded-full', $html);
        $this->assertStringContainsString('View project', $html);
        $this->assertStringContainsString($home->publicUrl(), $html);
    }

    public function test_reasons_render_all_three_placeholder_reasons(): void
    {
        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-reasons', $html);
        $this->assertStringContainsString('Three reasons to choose Borak', $html);
        $this->assertStringContainsString('Real-Life', $html);
        $this->assertStringContainsString('Built', $html);
        $this->assertStringContainsString('Boutique', $html);
        $this->assertStringContainsString('Banani, Gulshan and Baridhara', $html);
        $this->assertStringContainsString('Designed as a community, not a complex', $html);
        $this->assertStringContainsString('data-reasons-slide="0"', $html);
        $this->assertStringContainsString('data-reasons-slide="1"', $html);
        $this->assertStringContainsString('data-reasons-slide="2"', $html);

        // Template-motion wiring (Reasons deep review 2026-12-05): the
        // dots pager is replaced by a progress line with prev/next
        // arrows, and the title words carry the shared mask system
        // with a 90ms stagger. (No rotating badge — removed
        // 2026-12-06, HASAN's call.)
        $this->assertStringNotContainsString('data-reasons-dot=', $html);
        $this->assertStringContainsString('data-reasons-progress', $html);
        $this->assertStringContainsString('data-reasons-prev', $html);
        $this->assertStringContainsString('data-reasons-next', $html);
        $this->assertStringNotContainsString('reasons-era__badge', $html);
        $this->assertStringContainsString('reasons-era__media', $html);
        $this->assertStringContainsString('--word-delay: 90ms', $html);

        // CMS-driven, count-derived (2026-12-06): the pin length,
        // the pager total and the eyebrow all come from the actual
        // reason count, never a hard-coded 3. Sky background like
        // the intro section.
        $this->assertStringContainsString('--reasons-n: 3', $html);
        $this->assertStringContainsString('/ 03', $html);
        $this->assertStringContainsString('bg-era-sky', $html);
        $this->assertStringNotContainsString('data-reasons-slide="3"', $html);

        // Bundled fallbacks (no Media rows exist in the test database).
        $this->assertStringContainsString('reasons-location.jpg', $html);
        $this->assertStringContainsString('reasons-built.jpg', $html);
        $this->assertStringContainsString('reasons-boutique.jpg', $html);
    }

    public function test_trust_accordion_renders_four_items_with_per_project_rajuk_wording(): void
    {
        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-trust', $html);
        $this->assertStringContainsString('>Developer<', $html);
        $this->assertStringContainsString('>Sales &amp; Marketing<', $html);
        $this->assertStringContainsString('>RAJUK approved<', $html);
        $this->assertStringContainsString('>Since 1991<', $html);
        $this->assertStringContainsString('incorporated in Bangladesh on 18 August 1991', $html);
        $this->assertStringContainsString('RAJUK approval is granted per project', $html);

        // Reference design (2026-12-06): cream background, the ERA
        // tagline eyebrow, a thin vertical divider below it, large
        // navy serif titles in capitals with a thin "+" beside each,
        // and hairline dividers between the rows.
        $this->assertStringContainsString('bg-era-cream', $html);
        $this->assertStringContainsString('A place to live — to return year after year', $html);
        $this->assertStringContainsString('h-20 w-px bg-ink', $html);
        $this->assertStringContainsString('font-display', $html);
        $this->assertStringContainsString('text-era-navy uppercase', $html);
        $this->assertStringContainsString('trust-era__icon', $html);
        $this->assertStringContainsString('border-ink/10', $html);

        // All rows start closed (the reference shows every "+" ):
        // no panel carries is-open and every toggle reports
        // aria-expanded="false". The open/close state is client-side
        // only, derived from the DOM.
        $this->assertStringNotContainsString('trust-era__panel is-open', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringNotContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('data-trust-toggle="0"', $html);
        $this->assertStringContainsString('data-trust-toggle="3"', $html);
        $this->assertStringNotContainsString('data-trust-toggle="4"', $html);
        $this->assertStringContainsString('data-trust-panel="0"', $html);
        $this->assertStringContainsString('data-trust-panel="3"', $html);

        // No unverified specifics: no RAJUK reference number, no
        // contact numbers or email in the accordion copy.
        $this->assertStringNotContainsString('1262/4/46', $html);
        $this->assertStringNotContainsString('01713', $html);
        $this->assertStringNotContainsString('sales@borakbd.com', $html);
    }

    public function test_quote_section_does_not_render_on_homepage(): void
    {
        // The standalone Quote section retired 2026-12-06 (it
        // duplicated the Trust leader). The setup still creates a
        // quote-era block row — it must never render on the homepage.
        // Its quote + description now live in the Trust leader as
        // CMS-driven fields, rendering only when configured — never
        // "Do good and do well".
        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-quote-era', $html);
        $this->assertStringNotContainsString('id="quote-era-', $html);

        $this->assertStringNotContainsString('Do good', $html);
    }

    public function test_sections_resolve_in_plan_order_after_the_hero(): void
    {
        // The Featured section only renders when a published featured
        // project exists; without one the marker below would be absent
        // for an honest empty state, not a bug.
        $this->createPublishedFeaturedProject('Borak Test Residence', 'residential');

        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $positions = [
            'data-hero-era',
            'role="search"',
            'Landmarks',
            'Three reasons to choose Borak',
            'A place to live',
            // 'Since 1991' also lives in the page loader, so it
            // cannot anchor section order — the RAJUK item is the
            // trust accordion's unique tail marker.
            'RAJUK approved',
        ];

        $previous = -1;

        foreach ($positions as $marker) {
            $position = strpos($html, $marker);

            $this->assertNotFalse($position, "Marker [{$marker}] not found on the homepage.");
            $this->assertGreaterThan($previous, $position, "Marker [{$marker}] is out of plan order.");
            $previous = $position;
        }
    }

    private function createPublishedFeaturedProject(string $name, string $categorySlug): Project
    {
        $category = ProjectCategory::query()->firstOrCreate(
            ['slug' => $categorySlug],
            ['name' => ucfirst($categorySlug)],
        );

        return Project::factory()->create([
            'name' => $name,
            'category_id' => $category->getKey(),
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'project_status' => ProjectStatus::Ongoing,
            'is_featured' => true,
        ]);
    }

    private function createHomepageWithPhase3(): void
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
                'eyebrow' => 'Selected Projects',
                'heading' => 'Landmarks of Borak',
                'limit' => 6,
                'show_excerpt' => true,
                'show_view_all' => true,
                'view_all_label' => 'View all projects',
                'view_all_url' => '/projects',
            ]],
            ['block_type' => 'reasons', 'config' => ['note' => null]],
            // Explicit trust content: the block no longer falls back
            // to defaults (HASAN, 2026-12-13), so a test that needs
            // the accordion must configure it. These are the seeded
            // items, written here as the fixture.
            ['block_type' => 'trust', 'config' => [
                'eyebrow' => 'A place to live — to return year after year',
                'items' => [
                    ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991. A concern of the Unique Group, one of the largest and foremost diversified business entities in the country.'],
                    ['title' => 'Sales & Marketing', 'text' => 'Our sales team handles availability, payment plans and site visits. Send an enquiry through the contact page and the team will help you find the right home.'],
                    ['title' => 'RAJUK approved', 'text' => 'RAJUK approval is granted per project, not to the company as a whole. Each project page shows its own approval reference where one exists, and full documentation is available from the sales office on request.'],
                    ['title' => 'Since 1991', 'text' => 'Three decades of landmarks: from the 20-storied Unique Trade Centre — the country’s first intelligent commercial complex with multi-level basements — to the 23-storied Westin Dhaka, the first self-owned real five-star hotel in Bangladesh.'],
                ],
                'leader_person_id' => null,
                'leader_message' => null,
            ]],
            ['block_type' => 'quote-era', 'config' => ['portrait_media_id' => null, 'note' => null]],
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
    }
}
