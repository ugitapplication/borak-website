<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\Pages\HomepageSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 1 (Foundation): the header, preloader, scroll rail,
 * tokens/fonts and the user-first section order. Behavioural pins for
 * the chrome that every later phase builds on.
 */
class HomepageEraFoundationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_era_header_shows_projects_about_book_a_call_and_menu(): void
    {
        $this->createHomepageWithHero();
        $this->createHeaderNavigation();

        $html = $this->get('/')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('aria-label="Primary"', $header);
        $this->assertStringContainsString('Projects', $header);
        $this->assertStringContainsString('About Us', $header);
        $this->assertStringContainsString('Book a call', $header);
        $this->assertStringContainsString('href="'.route('contact').'"', $header);
        $this->assertStringContainsString('data-menu-open', $header);
        $this->assertStringContainsString('circular-logo', $header);
        $this->assertStringContainsString('data-scroll-rail', $header);
    }

    public function test_header_has_no_inline_mega_menu(): void
    {
        $this->createHomepageWithHero();
        $this->createHeaderNavigation();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('mega-panel', $html);
        $this->assertStringNotContainsString('data-mega-item', $html);
        $this->assertStringNotContainsString('data-mega-trigger', $html);
    }

    public function test_menu_overlay_keeps_the_full_grouped_navigation(): void
    {
        $this->createHomepageWithHero();

        $investors = NavigationItem::factory()->external('/investors')->create([
            'label' => 'Investors',
            'location' => NavigationItem::LOCATION_HEADER,
            'sort_order' => 30,
        ]);
        NavigationItem::factory()->childOf($investors)->external('/investors/financial-results')->create([
            'label' => 'Financial Results',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->external('/governance')->create([
            'label' => 'Governance',
            'location' => NavigationItem::LOCATION_HEADER,
            'sort_order' => 40,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('aria-label="Site menu"', $header);
        $this->assertStringContainsString('Investors', $header);
        $this->assertStringContainsString('Financial Results', $header);
        $this->assertStringContainsString('Governance', $header);
    }

    public function test_overlays_opt_out_of_lenis_so_their_own_scroll_works(): void
    {
        $this->createHomepageWithHero();
        $this->createHeaderNavigation();

        $html = $this->get('/')->assertOk()->getContent();

        // Stopping Lenis alone cannot make an overlay scrollable:
        // Lenis's wheel handler preventDefaults every wheel event
        // while stopped, so a scrollable overlay needs the opt-out —
        // Lenis checks data-lenis-prevent before its stopped branch
        // and lets the wheel through to the overlay's native scroll
        // (menu overlay: overflow-y auto; book-call panel:
        // overflow-y auto). The attribute must sit on the overlay
        // root itself, so it is in every wheel event's composed
        // path. (The leader dialog carries the same attribute; it
        // is pinned in HomepageTrustCmsTest, which renders it.)
        $this->assertOverlayCarriesLenisPrevent($html, 'id="site-menu-overlay"');
        $this->assertOverlayCarriesLenisPrevent($html, 'id="book-call-modal"');

        // The opt-out removes Lenis's preventDefault for wheels over
        // the modal, so the page needs the second lock — the body
        // overflow rule app.js already toggles via
        // data-book-call-open (the menu overlay has had its matching
        // body[data-menu-open] rule all along). Without it a wheel
        // over a panel that cannot scroll further would natively
        // scroll the page behind the modal.
        $motion = file_get_contents(base_path('resources/css/design-system/motion.css'));
        $this->assertNotFalse($motion);
        $this->assertStringContainsString("body[data-book-call-open='true']", $motion);
        $this->assertStringContainsString('overflow: hidden', $motion);
    }

    private function assertOverlayCarriesLenisPrevent(string $html, string $marker): void
    {
        $at = strpos($html, $marker);
        $this->assertNotFalse($at, "Expected to find {$marker} in the rendered page.");
        $preventAt = strpos($html, 'data-lenis-prevent', $at);
        $endAt = strpos($html, '>', $at);
        $this->assertNotFalse($preventAt, "Expected data-lenis-prevent on {$marker}.");
        $this->assertLessThan($endAt, $preventAt);
    }

    public function test_preloader_is_borak_blue_with_since_1991_and_a_progress_line(): void
    {
        $this->createHomepageWithHero();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="bre-loader"', $html);
        $this->assertStringContainsString('Since 1991', $html);
        $this->assertStringContainsString('loader-progress', $html);
        $this->assertStringContainsString('Dhaka', $html);
        $this->assertStringContainsString('Built for life.', $html);
        $this->assertStringContainsString('data-always-show="true"', $html);
        $this->assertStringContainsString("getEntriesByType('navigation')", $html);
        $this->assertStringContainsString('document.referrer', $html);
        $this->assertStringContainsString('bre-visited', $html);
    }

    public function test_preloader_is_gated_on_inner_pages(): void
    {
        $html = $this->get('/projects')->assertOk()->getContent();

        $this->assertStringContainsString('id="bre-loader"', $html);
        $this->assertStringContainsString('data-always-show="false"', $html);
    }

    public function test_hero_declares_its_dark_header_theme(): void
    {
        $this->createHomepageWithHero();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-header-theme="dark"', $html);
        $this->assertStringContainsString('data-scroll-rail', $html);
    }

    public function test_homepage_sections_follow_the_user_first_order(): void
    {
        $keys = collect(HomepageSections::SECTIONS)->map(fn (array $section): string => $section['key'])->all();

        // ERA Phase 5: the interim sections (leadership, intro, history,
        // what_we_do) retired and the closing section renamed contact →
        // cta — the plan's 12 sections + 2 slim strips, nothing else.
        // Clean rebuild (2026-12-05): the company intro returns as a
        // fixed section directly after Search, before Featured.
        // Quote retirement (2026-12-06): the standalone Quote section
        // leaves the homepage, its premium design now in the Trust
        // leader.
        // Location retirement (2026-12-06, HASAN): the Location
        // section leaves the homepage for now — its information is
        // already covered by Featured and the /projects area filter.
        // Project map return (2026-12-06, HASAN): the Google Maps
        // section comes back as its own closing section, directly
        // before the Final CTA — every published project pinned on
        // one map. Only `project_map` returns; the ERA `location`
        // section stays retired.
        $this->assertSame([
            'hero',
            'search',
            'intro',
            'featured',
            'reasons',
            'trust',
            'masterplan',
            'amenities',
            'interior',
            'architecture',
            'doors',
            'notice',
            'project_map',
            'cta',
        ], $keys);
    }

    public function test_era_tokens_fonts_and_motion_base_are_declared(): void
    {
        $tokens = (string) file_get_contents(base_path('resources/css/design-system/tokens.css'));

        $this->assertStringContainsString('--color-era-navy: #17233b', $tokens);
        $this->assertStringContainsString('--color-era-cream: #f3f3ec', $tokens);
        $this->assertStringContainsString('--color-era-sky: #c8d7e8', $tokens);
        $this->assertStringContainsString("--font-display: 'Gloock'", $tokens);
        $this->assertStringContainsString("--font-script: 'Great Vibes'", $tokens);
        $this->assertStringContainsString("--font-era-sans: 'Archivo'", $tokens);

        $motion = (string) file_get_contents(base_path('resources/css/design-system/motion.css'));

        $this->assertStringContainsString('[data-pinned-progress]', $motion);
        $this->assertStringContainsString('[data-magnetic]', $motion);
        $this->assertStringContainsString('.era-arch', $motion);

        $loaderCss = (string) file_get_contents(base_path('resources/css/public/loader.css'));

        $this->assertStringContainsString('background: #0f298f', $loaderCss);
        $this->assertStringContainsString('translate3d(0, -104%, 0)', $loaderCss);
        $this->assertStringContainsString('loader-progress 2.2s', $loaderCss);

        $appJs = (string) file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString('data-header-theme', $appJs);
        $this->assertStringContainsString('data-scroll-rail', $appJs);
        $this->assertStringContainsString('data-pinned-progress', $appJs);
        $this->assertStringContainsString('data-magnetic', $appJs);
        $this->assertStringNotContainsString('mega', $appJs);
    }

    public function test_layout_loads_the_era_google_fonts(): void
    {
        $this->createHomepageWithHero();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('fonts.googleapis.com/css2?family=Archivo', $html);
        $this->assertStringContainsString('family=Gloock', $html);
        $this->assertStringContainsString('family=Great+Vibes', $html);
    }

    private function createHomepageWithHero(): void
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
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Dhaka · Est. 1991 · A concern of Unique Group',
                'heading' => 'Built for life.',
                'description' => null,
                'background_media_id' => null,
                'cta_label' => 'Explore projects',
                'cta_url' => '/projects',
                'secondary_cta_label' => 'For landowners',
                'secondary_cta_url' => '/contact?purpose=landowner',
                'spotlight_project_id' => null,
                'align' => 'left',
            ],
            'label' => 'hero',
            'is_enabled' => true,
        ]);
    }

    private function createHeaderNavigation(): void
    {
        $about = Page::factory()->published()->create(['title' => 'About Us', 'slug' => 'about-us']);

        NavigationItem::factory()->external('/projects')->create([
            'label' => 'Projects',
            'location' => NavigationItem::LOCATION_HEADER,
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->forPage($about)->create([
            'label' => 'About Us',
            'location' => NavigationItem::LOCATION_HEADER,
            'sort_order' => 20,
        ]);
    }
}
