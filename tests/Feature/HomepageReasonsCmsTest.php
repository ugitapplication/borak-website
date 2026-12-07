<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\Blocks\Types\ReasonsBlock;
use Database\Seeders\Phase3BlocksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * CMS-driven Reasons (2026-12-06): the reasons come from the block
 * config repeater, so the editor can add, remove and reorder them.
 * The pin length, the pager total and the eyebrow all derive
 * from the actual count — 2, 3 or 4 reasons must each render
 * correctly, and a block with no reasons configured falls back to
 * the three placeholder defaults instead of rendering empty.
 * The rotating badge was removed 2026-12-06 (HASAN's call) and
 * the background is sky (bg-era-sky), like the intro section.
 */
class HomepageReasonsCmsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_three_cms_reasons_render_with_count_derived_markers(): void
    {
        $this->createHomepageWithReasons([
            ['title' => 'Real-Life Location', 'description' => 'Near the city’s best addresses.', 'caption' => 'A community, not a complex', 'label' => null, 'photo_media_id' => null],
            ['title' => 'Built to stay', 'description' => 'Three decades of craft.', 'caption' => null, 'label' => '02', 'photo_media_id' => null],
            ['title' => 'Boutique concept', 'description' => 'A curated portfolio.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
        ], 'Why Borak, in short');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Why Borak, in short', $html);
        $this->assertStringContainsString('Real-Life', $html);
        $this->assertStringContainsString('Built', $html);
        $this->assertStringContainsString('Boutique', $html);
        $this->assertStringContainsString('Near the city’s best addresses.', $html);
        $this->assertStringContainsString('A community, not a complex', $html);
        // The optional per-reason label renders as a kicker.
        $this->assertStringContainsString('>02<', $html);

        // Count-derived: pin var, pager total, slide range.
        $this->assertStringContainsString('--reasons-n: 3', $html);
        $this->assertStringContainsString('/ 03', $html);
        $this->assertStringContainsString('data-reasons-slide="2"', $html);
        $this->assertStringNotContainsString('data-reasons-slide="3"', $html);
        $this->assertStringContainsString('data-reasons-progress', $html);
        $this->assertStringContainsString('data-reasons-prev', $html);
        $this->assertStringContainsString('data-reasons-next', $html);

        // No rotating badge (removed 2026-12-06); sky background
        // like the intro section; taller photo frame (56vh cap).
        $this->assertStringNotContainsString('reasons-era__badge', $html);
        $this->assertStringContainsString('bg-era-sky', $html);
        $this->assertStringNotContainsString('bg-era-cream', $html);
        $this->assertStringContainsString('lg:max-h-[56vh]', $html);
        $this->assertStringNotContainsString('lg:max-h-[48vh]', $html);

        // Huge navy title (ERA reference proportion): much larger
        // than text-display, dark navy instead of near-black ink.
        // (No not-contains for text-display: other homepage sections
        // still use it; only the Reasons title changed.)
        $this->assertStringContainsString('text-[clamp(2.75rem,7vw,4rem)]', $html);
        $this->assertStringContainsString('text-era-navy', $html);

        // Stacked, centred layout (ERA reference): title on top, wide
        // landscape photo, description below — never the 2-col grid
        // with its portrait image that overflowed the stage and let
        // the pager cut through the description.
        $this->assertStringContainsString('aspect-[16/9]', $html);
        $this->assertStringContainsString('max-w-5xl', $html);
        $this->assertStringNotContainsString('lg:grid-cols-2', $html);
        $this->assertStringNotContainsString('aspect-[4/5]', $html);
    }

    public function test_two_reasons_render_with_a_shorter_pin_and_matching_eyebrow(): void
    {
        $this->createHomepageWithReasons([
            ['title' => 'First reason', 'description' => 'First description.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
            ['title' => 'Second reason', 'description' => 'Second description.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // Titles are split across two lines for the word-mask, so
        // assert the words, not the contiguous title string.
        $this->assertStringContainsString('First', $html);
        $this->assertStringContainsString('Second', $html);
        $this->assertStringContainsString('--reasons-n: 2', $html);
        $this->assertStringContainsString('/ 02', $html);
        $this->assertStringNotContainsString('reasons-era__badge', $html);
        $this->assertStringNotContainsString('Three reasons to choose Borak', $html);
        $this->assertStringContainsString('data-reasons-slide="1"', $html);
        $this->assertStringNotContainsString('data-reasons-slide="2"', $html);
        // The eyebrow falls back to the count when none is configured.
        $this->assertStringContainsString('Two reasons to choose Borak', $html);
    }

    public function test_four_reasons_render_with_a_longer_pin_and_matching_eyebrow(): void
    {
        $this->createHomepageWithReasons([
            ['title' => 'Reason one', 'description' => 'One.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
            ['title' => 'Reason two', 'description' => 'Two.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
            ['title' => 'Reason three', 'description' => 'Three.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
            ['title' => 'Reason four', 'description' => 'Four.', 'caption' => null, 'label' => null, 'photo_media_id' => null],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('--reasons-n: 4', $html);
        $this->assertStringContainsString('/ 04', $html);
        $this->assertStringContainsString('Four reasons to choose Borak', $html);
        $this->assertStringNotContainsString('reasons-era__badge', $html);
        $this->assertStringContainsString('data-reasons-slide="3"', $html);
        $this->assertStringNotContainsString('data-reasons-slide="4"', $html);
    }

    public function test_block_without_reasons_falls_back_to_the_three_defaults(): void
    {
        // A row seeded before the repeater existed carries only the
        // legacy note key; the renderer merges the block defaults, so
        // the section still shows the three placeholder reasons.
        $this->createHomepageWithReasons(null);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Three reasons to choose Borak', $html);
        $this->assertStringContainsString('Real-Life', $html);
        $this->assertStringContainsString('Built', $html);
        $this->assertStringContainsString('Boutique', $html);
        $this->assertStringContainsString('Banani, Gulshan and Baridhara', $html);
        $this->assertStringContainsString('--reasons-n: 3', $html);
        $this->assertStringNotContainsString('reasons-era__badge', $html);
        $this->assertStringContainsString('reasons-location.jpg', $html);
        $this->assertStringContainsString('reasons-built.jpg', $html);
        $this->assertStringContainsString('reasons-boutique.jpg', $html);
    }

    public function test_phase3_seeder_backfills_the_reasons_config_and_is_idempotent(): void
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
            'block_type' => 'reasons',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['note' => null],
            'label' => 'reasons',
            'is_enabled' => true,
        ]);

        $this->seed(Phase3BlocksSeeder::class);

        $config = $page->blocks()->where('block_type', 'reasons')->firstOrFail()->config;

        $this->assertIsArray($config['reasons'] ?? null);
        $this->assertCount(3, $config['reasons']);
        $this->assertSame('Real-Life Location', $config['reasons'][0]['title']);
        $this->assertArrayNotHasKey('note', $config);

        // A second run changes nothing and creates no second block.
        $this->seed(Phase3BlocksSeeder::class);

        $this->assertSame(1, $page->blocks()->where('block_type', 'reasons')->count());
        $this->assertCount(3, $page->blocks()->where('block_type', 'reasons')->firstOrFail()->config['reasons']);
    }

    public function test_reasons_block_defaults_carry_the_three_placeholders(): void
    {
        $defaults = ReasonsBlock::defaultReasons();

        $this->assertCount(3, $defaults);
        $this->assertSame('Real-Life Location', $defaults[0]['title']);
        $this->assertSame('Built to stay', $defaults[1]['title']);
        $this->assertSame('Boutique concept', $defaults[2]['title']);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $reasons  Null means
     *                                                          the legacy pre-repeater config (only a note key).
     */
    private function createHomepageWithReasons(?array $reasons, ?string $eyebrow = null): void
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $config = $reasons === null
            ? ['note' => null]
            : ['eyebrow' => $eyebrow, 'reasons' => $reasons];

        $page->blocks()->create([
            'block_type' => 'reasons',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => $config,
            'label' => 'reasons',
            'is_enabled' => true,
        ]);
    }
}
