<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Enquiry;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Support\Pages\HomepageSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 5 (Close & Polish): the Doors restyle, the Investor
 * notice slim strip, the Final CTA with its book-a-call button, the
 * real book-a-call modal, the cookie banner — and the retirement of
 * the interim homepage sections (leadership, intro, history,
 * what_we_do). Content rules pinned here: retiring the intro removes
 * the last homepage carrier of the unverified "Do good" quote, and
 * retiring the leadership grid removes its contradictory empty state
 * while the trust strip above already shows the board. The Final CTA
 * headline in a fresh seed is the reference template's closing line
 * as a placeholder — HASAN's wording approval is still open.
 */
class HomepagePhase5CloseTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_homepage_sections_are_the_plan_order_with_no_interim_sections(): void
    {
        $keys = collect(HomepageSections::SECTIONS)->map(fn (array $section): string => $section['key'])->all();

        // Clean rebuild (2026-12-05): the company intro returns as a
        // fixed section directly after Search, before Featured.
        // Quote retirement (2026-12-06): the standalone Quote section
        // leaves the homepage, its premium design now in the Trust
        // leader; 'quote-era' joins RETIRED_TYPES.
        // Location retirement (2026-12-06, HASAN): the Location
        // section leaves the homepage for now; 'location' joins
        // RETIRED_TYPES. Project map return (2026-12-06, HASAN):
        // the Google Maps section comes back as its own closing
        // section directly before the Final CTA, so 'project_map'
        // leaves RETIRED_TYPES and joins the registry instead.
        // Landmarks (2026-12-06, HASAN): the Westin Dhaka and the
        // Unique Trade Centre as a full-bleed showcase directly
        // after Trust, before Architecture.
        $this->assertSame([
            'hero',
            'search',
            'intro',
            'featured',
            'reasons',
            'trust',
            'landmarks',
            'masterplan',
            'amenities',
            'interior',
            'architecture',
            'doors',
            'notice',
            'project_map',
            'cta',
        ], $keys);

        $this->assertSame([
            'leadership_grid',
            'company_intro',
            'editorial',
            'timeline',
            'feature_list',
            'quote-era',
            'location',
        ], HomepageSections::RETIRED_TYPES);
    }

    public function test_retired_blocks_never_render_on_the_homepage(): void
    {
        $page = $this->createHomepageWithPhase5();

        // The interim blocks exist in the database, enabled, carrying
        // the exact wart copy — the registry must still keep them off
        // the page.
        $page->blocks()->create([
            'block_type' => 'leadership_grid',
            'sort_order' => 100,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Leadership',
                'heading' => 'The people steering the company',
                'intro' => 'Board and executive records appear here once they are verified and published.',
                'type' => 'all',
                'limit' => 4,
                'show_link' => true,
            ],
            'label' => 'Leadership',
            'is_enabled' => true,
        ]);
        $page->blocks()->create([
            'block_type' => 'editorial',
            'sort_order' => 101,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Who we are',
                'heading' => 'A company with a long history',
                'body' => '<p>DO GOOD, DO WELL — Salina Ali, Chairperson</p>',
                'media_id' => null,
                'media_position' => 'right',
                'tone' => 'default',
            ],
            'label' => 'Company introduction',
            'is_enabled' => true,
        ]);
        $page->blocks()->create([
            'block_type' => 'feature_list',
            'sort_order' => 102,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'What we do',
                'heading' => 'Development and building materials',
                'intro' => null,
                'items' => [],
                'columns' => 2,
            ],
            'label' => 'What the company does',
            'is_enabled' => true,
        ]);
        $page->blocks()->create([
            'block_type' => 'timeline',
            'sort_order' => 103,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Our history',
                'heading' => 'Milestones in our history',
                'intro' => null,
                'items' => [],
            ],
            'label' => 'Company history',
            'is_enabled' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('Board and executive records appear here', $html);
        $this->assertStringNotContainsString('DO GOOD, DO WELL', $html);
        $this->assertStringNotContainsString('Do good', $html);
        $this->assertStringNotContainsString('Development and building materials', $html);
        $this->assertStringNotContainsString('Milestones in our history', $html);
        $this->assertStringNotContainsString('data-quote-era', $html);
        $this->assertStringNotContainsString('data-location', $html);

        // The retired rows are still in the database — unregistering
        // only, never deleting data. Six, not four: the Phase 5
        // setup's own quote-era and location rows retired with their
        // sections (2026-12-06) and count as retired rows too.
        $this->assertSame(6, $page->blocks()->whereIn('block_type', HomepageSections::RETIRED_TYPES)->count());
    }

    public function test_doors_section_renders_after_architecture_and_before_notice(): void
    {
        $this->createHomepageWithPhase5();

        $content = (string) $this->get('/')->assertOk()->getContent();

        $architecture = strpos($content, 'ARCHITECTURE');
        $doors = strpos($content, 'id="doors"');
        $notice = strpos($content, 'Phase 5 notice marker.');

        $this->assertNotFalse($architecture);
        $this->assertNotFalse($doors);
        $this->assertNotFalse($notice);
        $this->assertLessThan($doors, $architecture);
        $this->assertLessThan($notice, $doors);
    }

    public function test_project_map_renders_after_notice_and_before_cta(): void
    {
        $this->createHomepageWithPhase5();

        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'latitude' => 23.7937,
            'longitude' => 90.4066,
            'area' => 'Banani',
            'city' => 'Dhaka',
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $notice = strpos($content, 'Phase 5 notice marker.');
        $map = strpos($content, 'Find our projects');
        // Not 'Book a call': the Architecture section carries a
        // "Book a call now" button of its own, earlier on the page.
        $cta = strpos($content, 'cta-era__clip');

        $this->assertNotFalse($notice);
        $this->assertNotFalse($map);
        $this->assertNotFalse($cta);
        $this->assertLessThan($map, $notice);
        $this->assertLessThan($cta, $map);

        $this->assertStringContainsString('1 project on the map', $content);
        $this->assertStringContainsString('project-map-data-', $content);
        $this->assertStringContainsString('Borak Mehnur', $content);

        // Only the map returns — the ERA horizontal-scroll Location
        // section stays retired and renders nothing.
        $this->assertStringNotContainsString('data-location', $content);
    }

    public function test_doors_section_keeps_its_two_links(): void
    {
        $this->createHomepageWithPhase5();

        $response = $this->get('/')->assertOk();

        $response->assertSee('Partners & Buyers');
        $response->assertSee('For Buyers');
        $response->assertSee('Find your next address');
        $response->assertSee(route('buyers.index', [], false), false);
        $response->assertSee('For Land Owners');
        $response->assertSee('Partner with Borak');
        $response->assertSee(route('landowners.index', [], false), false);
        $response->assertDontSee('Careers');
        $response->assertDontSee('I want to build.');
    }

    public function test_investor_notice_renders_as_a_slim_strip_with_its_cms_content(): void
    {
        $this->createHomepageWithPhase5();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('notice-era', $html);
        $this->assertStringContainsString('Phase 5 notice marker.', $html);
    }

    public function test_final_cta_opens_the_book_a_call_modal(): void
    {
        $this->createHomepageWithPhase5();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('cta-era__clip', $html);
        $this->assertStringContainsString('data-book-call-open', $html);
        $this->assertStringContainsString('Book a call', $html);
    }

    public function test_book_call_modal_is_present_with_a_real_form(): void
    {
        $this->createHomepageWithPhase5();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-book-call-modal', $html);
        $this->assertStringContainsString('data-book-call-form', $html);
        $this->assertStringContainsString('action="'.route('enquiries.store').'"', $html);
        $this->assertStringContainsString('name="purpose" value="call"', $html);
        $this->assertStringContainsString('name="consent"', $html);
        $this->assertStringContainsString('data-book-call-success', $html);
        // The modal is hidden until JS opens it; without JS the
        // triggers are plain links to /contact.
        $this->assertStringContainsString('We&rsquo;ve received your request', $html);
    }

    public function test_book_call_submission_stores_a_real_call_enquiry(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $this->postJson(route('enquiries.store'), [
            'name' => 'Tanvir Hasan',
            'phone' => '+8801712345678',
            'email' => 'tanvir@example.test',
            'purpose' => 'call',
            'message' => 'Please call me about Borak Park Valley.',
            'consent' => '1',
            'website' => '',
        ])
            ->assertCreated()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Tanvir Hasan',
            'phone' => '+8801712345678',
            'purpose' => 'call',
            'status' => 'new',
        ]);

        $this->assertNotNull(Enquiry::query()->firstOrFail()->email_sent_at);
    }

    public function test_book_call_submission_rejects_a_missing_purpose(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $this->postJson(route('enquiries.store'), [
            'name' => 'Tanvir Hasan',
            'phone' => '+8801712345678',
            'purpose' => 'callback',
            'message' => 'Please call me.',
            'consent' => '1',
            'website' => '',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_cookie_banner_shows_visible_text(): void
    {
        $this->createHomepageWithPhase5();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-cookie-banner', $html);
        $this->assertStringContainsString('We use cookies to make this site work', $html);
        $this->assertStringContainsString('data-cookie-accept', $html);
        $this->assertStringContainsString('data-cookie-decline', $html);
    }

    public function test_homepage_has_no_do_good_quote_anywhere(): void
    {
        $this->createHomepageWithPhase5();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('Do good', $html);
        $this->assertStringNotContainsString('DO GOOD', $html);
    }

    /**
     * The CTA panel's hidden state is a clip-path (inset 0 0 100% 0).
     * An element with zero visible area never intersects its own
     * IntersectionObserver, so the shared [data-reveal] observer can
     * never reveal it — the clip must be opened by an observer on the
     * un-clipped parent section. Pin that mechanism in app.js so a
     * future edit cannot silently hide the whole Final CTA again.
     */
    public function test_cta_clip_reveal_is_observed_on_the_section_not_the_panel(): void
    {
        $js = file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString('.cta-era__clip', $js);
        $this->assertStringContainsString('clipObserver.observe(section)', $js);
        $this->assertStringContainsString("clip.classList.add('is-visible')", $js);
    }

    private function createHomepageWithPhase5(): Page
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
            ['block_type' => 'doors', 'config' => ['note' => null]],
            ['block_type' => 'notice', 'config' => [
                'eyebrow' => 'Investor relations',
                'body' => 'Phase 5 notice marker.',
                'tone' => 'brand',
                'cta_label' => 'Contact us',
                'cta_url' => '/contact',
            ]],
            ['block_type' => 'project_map', 'config' => [
                'eyebrow' => 'Locations',
                'heading' => 'Find our projects',
                'intro' => null,
            ]],
            ['block_type' => 'cta', 'config' => [
                'style' => 'panel',
                'eyebrow' => 'Contact',
                'heading' => 'Speak with the company',
                'heading_accent' => null,
                'description' => 'For company and project enquiries, contact the BORAK team.',
                'background_media_id' => null,
                'button_label' => 'Book a call',
                'button_url' => '/contact',
                'button_action' => 'book_a_call',
                'secondary_button_label' => null,
                'secondary_button_url' => null,
            ]],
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
