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
 * Founder & Managing Director on seeded homepages) — never a board
 * grid, never the Chairperson, and never a person's stored quote.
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

        $this->assertStringContainsString('data-trust-leader', $html);
        $this->assertStringContainsString('Mr Mohd Noor Ali', $html);
        $this->assertStringContainsString('Founder &amp; Managing Director', $html);
        $this->assertStringContainsString('We build homes that outlive us.', $html);
        $this->assertStringContainsString($md->publicUrl(), $html);

        // No stored quote, no Chairperson, no board grid.
        $this->assertStringNotContainsString('more than just constructing buildings', $html);
        $this->assertStringNotContainsString('Do good', $html);
        $this->assertStringNotContainsString('Mrs Salina Ali', $html);
        $this->assertStringNotContainsString('Board of Directors', $html);
        $this->assertStringNotContainsString('View leadership', $html);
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
