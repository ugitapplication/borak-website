<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\LeadershipGroup;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 3 (Find & Trust): the search strip, Featured projects
 * with category filter chips, the Three Reasons pinned slider, the
 * Trust accordion + board leadership strip, and the Quote + Who We
 * Are section — in the plan's user-first order, directly after the
 * hero. Content rules pinned here: the quote renders ONLY the
 * verified company line (never "Do good and do well"), the RAJUK
 * item makes no blanket company claim, and the leadership strip
 * never renders a person's stored quote.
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

        // No unverified specifics: no RAJUK reference number, no
        // contact numbers or email in the accordion copy.
        $this->assertStringNotContainsString('1262/4/46', $html);
        $this->assertStringNotContainsString('01713', $html);
        $this->assertStringNotContainsString('sales@borakbd.com', $html);
    }

    public function test_trust_leadership_strip_pulls_board_people_but_never_their_quotes(): void
    {
        // The board group already exists in a fresh database: the
        // leadership-groups migration seeds it. Fall back to the
        // factory only if it is somehow missing.
        $board = LeadershipGroup::board() ?? LeadershipGroup::factory()->board()->create();

        // The stored quote deliberately contains the unverified line:
        // the strip must show the person and never the quote.
        $chair = Person::factory()->create([
            'name' => 'Mrs Salina Ali',
            'position_title' => 'Chairperson',
            'quote' => 'Following our philosophy of ‘Do good and do well’, we are committed to supporting the nation’s growth.',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Managing Director',
            'quote' => 'Real estate is more than just constructing buildings.',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $board->people()->attach($chair->getKey(), ['designation' => 'Chairperson', 'display_order' => 1, 'is_primary' => true]);
        $board->people()->attach($md->getKey(), ['designation' => 'Managing Director', 'display_order' => 2, 'is_primary' => false]);

        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Board of Directors', $html);
        $this->assertStringContainsString('Mrs Salina Ali', $html);
        $this->assertStringContainsString('Mr Mohd Noor Ali', $html);
        $this->assertStringContainsString('Chairperson', $html);
        $this->assertStringContainsString('Managing Director', $html);
        $this->assertStringContainsString(route('company.leadership'), $html);

        // The unverified quote must not leak through the strip.
        $this->assertStringNotContainsString('Do good', $html);
        $this->assertStringNotContainsString('more than just constructing buildings', $html);
    }

    public function test_quote_renders_only_the_verified_company_line(): void
    {
        $this->createHomepageWithPhase3();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-quote-era', $html);
        $this->assertStringContainsString('Exceeding today&rsquo;s blueprint is our passion.', $html);
        $this->assertStringContainsString('Mohd. Noor Ali', $html);
        $this->assertStringContainsString('Setting trends, shaping new standards of lifestyle', $html);
        $this->assertStringContainsString('More about us', $html);
        $this->assertStringContainsString('href="/about-us"', $html);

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
            'Why Borak',
            'Exceeding today',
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
            ['block_type' => 'trust', 'config' => ['note' => null]],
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
