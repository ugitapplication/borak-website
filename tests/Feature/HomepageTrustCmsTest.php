<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Person;
use Database\Seeders\Phase3BlocksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Trust accordion — CMS-driven, ERA reference design (2026-12-06).
 *
 * The section is cream with the ERA tagline eyebrow, a thin vertical
 * divider, and large navy serif titles in capitals, each with a thin
 * "+" that rotates to "×" when open. All rows start closed; only one
 * opens at a time. The items come from a repeater in admin (1 to 6),
 * falling back to the four defaults when a block has none
 * configured. Below the accordion sits ONE featured leader (the
 * Founder & Managing Director on seeded homepages) in the retired
 * Quote section's premium dark-navy design — a large serif quote, a
 * short description and the leader's large photo, all CMS-driven.
 * The long leader message never renders inline: only a short excerpt
 * plus a "View full message" overlay. Never a board grid, never the
 * Chairperson, and never a person's stored quote. The standalone
 * Quote section retired 2026-12-06 — a quote-era block row never
 * renders on the homepage.
 */
class HomepageTrustCmsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_trust_renders_reference_design_with_four_default_items(): void
    {
        // A block seeded before the repeater existed carries only
        // ['note' => null] — it must fall back to the four defaults,
        // never render empty.
        $this->createHomepageWithTrust(['note' => null]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-trust', $html);
        $this->assertStringContainsString('bg-era-cream', $html);
        $this->assertStringContainsString('A place to live — to return year after year', $html);
        $this->assertStringContainsString('h-20 w-px bg-ink', $html);
        $this->assertStringContainsString('>Developer<', $html);
        $this->assertStringContainsString('>Sales &amp; Marketing<', $html);
        $this->assertStringContainsString('>RAJUK approved<', $html);
        $this->assertStringContainsString('>Since 1991<', $html);
        $this->assertStringContainsString('incorporated in Bangladesh on 18 August 1991', $html);
        $this->assertStringContainsString('Three decades of landmarks', $html);
        $this->assertStringContainsString('font-display', $html);
        $this->assertStringContainsString('text-era-navy uppercase', $html);
        $this->assertStringContainsString('trust-era__icon', $html);
        $this->assertStringContainsString('trust-era__panel', $html);
        $this->assertStringContainsString('border-ink/10', $html);

        // All rows start closed: no panel is open and every toggle
        // reports aria-expanded="false".
        $this->assertStringNotContainsString('trust-era__panel is-open', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringNotContainsString('aria-expanded="true"', $html);

        // No leader is configured on a legacy block, so no leader
        // renders — the accordion still renders.
        $this->assertStringNotContainsString('data-trust-leader', $html);
    }

    public function test_trust_renders_cms_items(): void
    {
        $this->createHomepageWithTrust([
            'eyebrow' => 'Why families choose us',
            'items' => [
                ['title' => 'Prime locations', 'text' => 'Every address is chosen for its neighbourhood first.'],
                ['title' => 'Built to last', 'text' => 'Concrete, steel and craft that outlive trends.'],
            ],
            'leader_person_id' => null,
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Why families choose us', $html);
        $this->assertStringContainsString('>Prime locations<', $html);
        $this->assertStringContainsString('>Built to last<', $html);
        $this->assertStringContainsString('Every address is chosen for its neighbourhood first.', $html);
        $this->assertStringContainsString('data-trust-toggle="0"', $html);
        $this->assertStringContainsString('data-trust-toggle="1"', $html);
        $this->assertStringNotContainsString('data-trust-toggle="2"', $html);

        // The four defaults do not leak through a configured block.
        $this->assertStringNotContainsString('>Developer<', $html);
        $this->assertStringNotContainsString('>RAJUK approved<', $html);
        $this->assertStringNotContainsString('Three decades of landmarks', $html);
    }

    public function test_trust_leader_renders_configured_person_without_quote_or_board(): void
    {
        // The stored quote deliberately contains a line that must
        // never render in this section.
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'quote' => 'Real estate is more than just constructing buildings.',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_message' => 'We build homes that outlive us.',
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // Dark-navy premium design (the retired Quote section's
        // look): big serif quote + short description + photo.
        $this->assertStringContainsString('data-trust-leader', $html);
        $this->assertStringContainsString('bg-era-navy', $html);
        $this->assertStringContainsString('Who we are', $html);
        $this->assertStringContainsString('Exceeding today’s blueprint is our passion.', $html);
        $this->assertStringContainsString('Setting trends, shaping new standards of lifestyle', $html);
        $this->assertStringContainsString('More about us', $html);
        $this->assertStringContainsString('href="/about-us"', $html);

        $this->assertStringContainsString('Mr Mohd Noor Ali', $html);
        $this->assertStringContainsString('Founder &amp; Managing Director', $html);
        $this->assertStringContainsString($md->publicUrl(), $html);

        // A short message renders in full, inline — no excerpt, no
        // "View full message" button, no overlay. The actions row
        // still renders with "More about us".
        $this->assertStringContainsString('We build homes that outlive us.', $html);
        $this->assertStringNotContainsString('View full message', $html);
        $this->assertStringNotContainsString('leader-dialog', $html);
        $this->assertStringNotContainsString('data-message-open', $html);
        $this->assertStringContainsString('data-trust-leader-actions', $html);

        // No stored quote, no Chairperson, no board grid.
        $this->assertStringNotContainsString('more than just constructing buildings', $html);
        $this->assertStringNotContainsString('Do good', $html);
        $this->assertStringNotContainsString('Mrs Salina Ali', $html);
        $this->assertStringNotContainsString('Board of Directors', $html);
        $this->assertStringNotContainsString('View leadership', $html);
    }

    public function test_trust_leader_renders_cms_quote_and_description(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_quote' => 'We build for the next generation.',
            'leader_description' => 'Homes that hold their value for decades.',
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('We build for the next generation.', $html);
        $this->assertStringContainsString('Homes that hold their value for decades.', $html);

        // The defaults do not leak through a configured block.
        $this->assertStringNotContainsString('Exceeding today', $html);
        $this->assertStringNotContainsString('Setting trends, shaping new standards', $html);
    }

    public function test_trust_leader_long_message_renders_excerpt_and_overlay_only(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        // A long message: the first 160 characters are the excerpt,
        // the rest lives only in the overlay. The tail is a
        // distinctive sentence that must appear exactly once (in the
        // modal), never in the visible leader block.
        $message = 'Borak Real Estate began its journey in 1991 with a mission to revolutionize the Real Estate Industry in Bangladesh. Over the years, this journey of excellence has been marked by numerous iconic projects, each a testament to quality.';
        $tail = 'each a testament to quality.';

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_message' => $message,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-trust-leader', $html);
        $this->assertStringContainsString('Borak Real Estate began its journey in 1991', $html);
        $this->assertStringContainsString('View full message', $html);
        $this->assertStringContainsString('data-message-open="trust-message-', $html);
        $this->assertStringContainsString('class="leader-dialog"', $html);

        // The overlay is the site's leader-message dialog — the same
        // full-screen navy overlay the leadership grid has always
        // used (native <dialog>, clip reveal from the top, portrait
        // + name + quote + full message), shared through the
        // leader-message-dialog partial. NOT the book-a-call modal
        // and NOT a second custom modal.
        $this->assertStringContainsString('class="leader-dialog"', $html);
        $this->assertStringContainsString('id="trust-message-', $html);
        $this->assertStringContainsString('data-message-open="trust-message-', $html);
        $this->assertStringContainsString('leader-dialog__item', $html);
        $this->assertStringContainsString('Close message', $html);
        // (The site's own book-a-call modal is in the layout on every
        // page, so its .book-call classes are present by design — the
        // proof the trust dialog is NOT it is the leader-dialog
        // class + the trust-message id on the <dialog> above.)
        $this->assertStringNotContainsString('class="trust-message"', $html);
        $this->assertStringNotContainsString('trust-message__panel', $html);
        $this->assertStringNotContainsString('data-trust-message-modal', $html);
        $this->assertStringNotContainsString('data-trust-message-open', $html);

        // The two actions sit in one flex row with a clear gap, never
        // stuck together on one line: the wrapper opens before
        // "View full message", which comes before "More about us".
        $this->assertStringContainsString('data-trust-leader-actions', $html);
        $this->assertStringContainsString('flex flex-wrap items-center gap-x-8 gap-y-3', $html);

        $actionsAt = strpos($html, 'data-trust-leader-actions');
        $buttonAt = strpos($html, 'View full message');
        $linkAt = strpos($html, 'More about us');
        $this->assertNotFalse($actionsAt);
        $this->assertNotFalse($buttonAt);
        $this->assertNotFalse($linkAt);
        $this->assertLessThan($buttonAt, $actionsAt);
        $this->assertLessThan($linkAt, $buttonAt);

        // The tail appears exactly once in the whole page — inside
        // the hidden overlay, never inline in the leader block.
        $this->assertSame(1, substr_count($html, $tail));
    }

    public function test_leader_dialog_stops_lenis_while_open_and_restarts_it_on_close(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_message' => 'Borak Real Estate began its journey in 1991 with a mission to revolutionize the Real Estate Industry in Bangladesh. Over the years, this journey of excellence has been marked by numerous iconic projects, each a testament to quality.',
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // Lenis smooth-scrolls the page by hijacking wheel events:
        // while the dialog is open it must be stopped, or a wheel
        // over the letter scrolls the page underneath instead of
        // the dialog. The wiring travels with the dialog in the
        // shared partial, so the calls are in the rendered page.
        // Optional chaining: window.__lenis is null under reduced
        // motion, where there is no Lenis at all.
        $this->assertStringContainsString('window.__lenis?.stop()', $html);
        $this->assertStringContainsString('window.__lenis?.start()', $html);

        // Order pins the calls to the right paths: stop is in the
        // open handler (right after showModal), start is inside
        // closeDialog (both the animated finish and the
        // reduced-motion branch), which every close path — both
        // Close buttons, Escape, backdrop — funnels through.
        $showModalAt = strpos($html, 'dialog.showModal()');
        $stopAt = strpos($html, 'window.__lenis?.stop()');
        $closeAt = strpos($html, 'function closeDialog()');
        $startAt = strpos($html, 'window.__lenis?.start()');
        $this->assertNotFalse($showModalAt);
        $this->assertNotFalse($stopAt);
        $this->assertNotFalse($closeAt);
        $this->assertNotFalse($startAt);
        $this->assertLessThan($stopAt, $showModalAt);
        $this->assertLessThan($closeAt, $stopAt);
        $this->assertLessThan($startAt, $closeAt);

        // Stopping Lenis alone cannot make the dialog scrollable:
        // Lenis's wheel handler preventDefaults every wheel event
        // while stopped, so the dialog needs the opt-out — the
        // <dialog> carries data-lenis-prevent, which Lenis checks
        // before its stopped branch and lets through to the dialog's
        // native scroll (overflow-y: auto).
        $this->assertStringContainsString('<dialog', $html);
        $dialogAt = strpos($html, '<dialog');
        $preventAt = strpos($html, 'data-lenis-prevent', $dialogAt);
        $dialogEndAt = strpos($html, '>', $dialogAt);
        $this->assertNotFalse($preventAt);
        $this->assertLessThan($dialogEndAt, $preventAt);

        // The restart must be reachable on the reduced-motion path
        // too, not only after the close animation: the immediate
        // dialog.close() in closeDialog is followed by a start.
        $reducedAt = strpos($html, "if (window.matchMedia('(prefers-reduced-motion: reduce)').matches)");
        $this->assertNotFalse($reducedAt);
        $this->assertLessThan($startAt, $reducedAt);
    }

    public function test_trust_leader_no_message_renders_no_excerpt_button_or_overlay(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-trust-leader', $html);
        $this->assertStringNotContainsString('View full message', $html);
        $this->assertStringNotContainsString('data-message-open', $html);
        $this->assertStringNotContainsString('leader-dialog', $html);
        $this->assertStringNotContainsString('data-trust-message-excerpt', $html);

        // The actions row still renders with only "More about us" —
        // no gap left behind by the missing message.
        $this->assertStringContainsString('data-trust-leader-actions', $html);
        $this->assertStringContainsString('More about us', $html);
    }

    public function test_trust_leader_empty_quote_and_description_fall_back_to_verified_defaults_in_order(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_quote' => '',
            'leader_description' => '',
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // Empty quote/description fall back to the verified company
        // line — the same fallback the eyebrow and the items already
        // use, so the leader block never renders empty or broken.
        // The quote is the section: without it the dark-navy block
        // would be an empty premium shell, so "empty" does not mean
        // "omit" here (unlike the optional leader message).
        $this->assertStringContainsString('Exceeding today’s blueprint is our passion.', $html);
        $this->assertStringContainsString('Setting trends, shaping new standards of lifestyle', $html);

        // Rendered order is clean: eyebrow → quote → name/position →
        // description. The quote comes first with the name as its
        // attribution below it, as in the retired Quote section.
        $eyebrowAt = strpos($html, 'Who we are');
        $quoteAt = strpos($html, 'Exceeding today');
        $nameAt = strpos($html, 'Mr Mohd Noor Ali');
        $descriptionAt = strpos($html, 'Setting trends');
        $this->assertNotFalse($eyebrowAt);
        $this->assertNotFalse($quoteAt);
        $this->assertNotFalse($nameAt);
        $this->assertNotFalse($descriptionAt);
        $this->assertLessThan($quoteAt, $eyebrowAt);
        $this->assertLessThan($nameAt, $quoteAt);
        $this->assertLessThan($descriptionAt, $nameAt);
    }

    public function test_trust_leader_without_photo_spans_full_width(): void
    {
        // Person::factory creates no photo (photo_media_id null),
        // so the text column must take the whole row instead of
        // leaving an empty photo column on desktop.
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $md->getKey(),
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-trust-leader', $html);
        $this->assertStringContainsString('lg:col-span-12 max-w-3xl', $html);
        $this->assertStringNotContainsString('lg:col-span-7', $html);
    }

    public function test_quote_section_never_renders_on_homepage(): void
    {
        // The setup creates a quote-era block row (as a fresh
        // homepage would have had one). It must never render: the
        // section retired 2026-12-06 and its design now lives in the
        // Trust leader.
        $this->createHomepageWithTrust(['note' => null]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-quote-era', $html);
        $this->assertStringNotContainsString('id="quote-era-', $html);
    }

    public function test_trust_leader_renders_nothing_when_unconfigured(): void
    {
        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => null,
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-trust-leader', $html);
        $this->assertStringNotContainsString('id="trust-leader-', $html);
        $this->assertStringNotContainsString('leader-dialog', $html);
        $this->assertStringNotContainsString('bg-era-navy', $html);
        $this->assertStringContainsString('>Developer<', $html);
    }

    public function test_trust_leader_does_not_render_unpublished_person(): void
    {
        $draft = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
        ]);

        $this->createHomepageWithTrust([
            'eyebrow' => 'A place to live — to return year after year',
            'items' => [
                ['title' => 'Developer', 'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991.'],
            ],
            'leader_person_id' => $draft->getKey(),
            'leader_message' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // An unpublished person can never be surfaced by stale block
        // configuration.
        $this->assertStringNotContainsString('data-trust-leader', $html);
        $this->assertStringContainsString('>Developer<', $html);
    }

    public function test_phase3_seeder_backfills_legacy_trust_block_and_is_idempotent(): void
    {
        $md = Person::factory()->create([
            'name' => 'Mr Mohd Noor Ali',
            'position_title' => 'Founder & Managing Director',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->createHomepageWithTrust(['note' => null]);

        $this->seed(Phase3BlocksSeeder::class);

        $page = Page::query()->where('slug', Page::homeSlug())->firstOrFail();
        $trust = $page->blocks()->where('block_type', 'trust')->firstOrFail();
        $config = $trust->config ?? [];

        $this->assertArrayHasKey('items', $config);
        $this->assertCount(4, $config['items']);
        $this->assertSame('Developer', $config['items'][0]['title']);
        $this->assertSame('A place to live — to return year after year', $config['eyebrow']);
        $this->assertSame($md->getKey(), $config['leader_person_id']);
        $this->assertSame('Exceeding today’s blueprint is our passion.', $config['leader_quote']);
        $this->assertSame('Setting trends, shaping new standards of lifestyle in real estate development in Bangladesh since 1991.', $config['leader_description']);
        $this->assertArrayNotHasKey('note', $config);

        // Second run: still one trust block, config untouched.
        $this->seed(Phase3BlocksSeeder::class);

        $this->assertSame(1, $page->blocks()->where('block_type', 'trust')->count());
        $trust->refresh();
        $this->assertSame($config, $trust->config);
    }

    public function test_phase3_seeder_leaves_admin_configured_trust_block_alone(): void
    {
        $custom = [
            'eyebrow' => 'Why families choose us',
            'items' => [
                ['title' => 'Prime locations', 'text' => 'Every address is chosen for its neighbourhood first.'],
            ],
            'leader_person_id' => null,
            'leader_message' => null,
        ];

        $this->createHomepageWithTrust($custom);

        $this->seed(Phase3BlocksSeeder::class);

        $page = Page::query()->where('slug', Page::homeSlug())->firstOrFail();
        $trust = $page->blocks()->where('block_type', 'trust')->firstOrFail();

        $this->assertSame($custom, $trust->config);
    }

    private function createHomepageWithTrust(array $trustConfig): void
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
            ['block_type' => 'trust', 'config' => $trustConfig],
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
