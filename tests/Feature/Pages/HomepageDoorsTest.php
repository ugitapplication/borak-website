<?php

namespace Tests\Feature\Pages;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Blocks\Types\DoorsBlock;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageDoorsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_doors_section_renders_after_architecture_and_before_notice(): void
    {
        Project::factory()->published()->create(['is_featured' => true]);

        $this->makeHomepage([
            ['project_grid', $this->projectGridConfig()],
            ['architecture', ['note' => null]],
            ['doors', $this->doorsConfig()],
            ['notice', [
                'eyebrow' => 'Investor relations',
                'body' => 'Doors placement notice marker.',
                'tone' => 'brand',
                'cta_label' => 'Contact us',
                'cta_url' => '/contact',
            ]],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        // The Featured heading renders one word per line since the
        // ERA restyle (2026-12-05), so the contiguous heading never
        // appears in the markup — the first word is the marker.
        $featured = strpos($content, 'Signature');
        $architecture = strpos($content, 'ARCHITECTURE');
        $doors = strpos($content, 'id="doors"');
        $notice = strpos($content, 'Doors placement notice marker.');

        $this->assertNotFalse($featured);
        $this->assertNotFalse($architecture);
        $this->assertNotFalse($doors);
        $this->assertNotFalse($notice);
        // ERA Phase 5 user-first order: featured, then architecture,
        // then doors, then the investor notice — the retired "what we
        // do" section no longer renders on the homepage at all.
        $this->assertLessThan($architecture, $featured);
        $this->assertLessThan($doors, $architecture);
        $this->assertLessThan($notice, $doors);
    }

    public function test_doors_section_shows_two_doors_buyers_first_with_their_links(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Partners & Buyers');
        $response->assertSee('Build with us,');
        $response->assertSee('live with us');

        // Buyers first, Landowners second.
        $response->assertSee('For Buyers');
        $response->assertSee('Find your next address');
        $response->assertSee('Explore residences and commercial spaces crafted for comfort, light and lasting value in Dhaka\'s most established neighbourhoods.');
        $response->assertSee('Explore Buyers');
        $response->assertSee(route('buyers.index', [], false), false);
        $response->assertSee('For Land Owners');
        $response->assertSee('Partner with Borak');
        $response->assertSee('Unlock the true potential of your land through a transparent, timely and high-value partnership with a trusted developer since 1991.');
        $response->assertSee('Explore Land Owners');
        $response->assertSee(route('landowners.index', [], false), false);

        $content = (string) $response->getContent();
        $this->assertLessThan(
            strpos($content, 'For Land Owners'),
            strpos($content, 'For Buyers')
        );

        // No Careers panel.
        $response->assertDontSee('Careers');
        $response->assertDontSee('I want to build.');
        $response->assertDontSee('See open roles');
        $response->assertDontSee('doors-careers.jpg');
    }

    public function test_doors_section_descriptions_are_short_and_present(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();
        $doors = $this->doorsSection($content);

        // Descriptions are present (the Dec 3 no-description rule was
        // superseded by the ERA reference, 2026-12-06) and short —
        // each default is well under the 200-character CMS cap.
        $this->assertStringContainsString('Explore residences and commercial spaces', $doors);
        $this->assertStringContainsString('Unlock the true potential of your land', $doors);

        $config = $this->doorsConfig();
        $this->assertLessThanOrEqual(200, mb_strlen($config['buyers']['description']));
        $this->assertLessThanOrEqual(200, mb_strlen($config['landowners']['description']));
    }

    public function test_doors_section_has_no_bangla_text_and_no_old_copy(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $doors = $this->doorsSection($content);

        // No Bangla glosses anywhere in the section.
        $this->assertStringNotContainsString('জমি', $doors);
        $this->assertStringNotContainsString('ঠিকানা', $doors);
        $this->assertStringNotContainsString('কর্মজীবন', $doors);
        $this->assertStringNotContainsString('তিনটি পথ', $doors);

        // The old three-door copy is gone: no numbered mono labels,
        // no first-person headlines, no underlined text CTAs.
        $this->assertStringNotContainsString('01 — Landowners', $doors);
        $this->assertStringNotContainsString('02 — Buyers', $doors);
        $this->assertStringNotContainsString('03 — Careers', $doors);
        $this->assertStringNotContainsString('I own land.', $doors);
        $this->assertStringNotContainsString('I need an address.', $doors);
        $this->assertStringNotContainsString('I want to build.', $doors);
        $this->assertStringNotContainsString('Partner with us', $doors);
        $this->assertStringNotContainsString('Find your address', $doors);
    }

    public function test_doors_section_uses_bundled_fallback_photographs(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('images/landowners-hero.jpg', false);
        // Buyers falls back to a stock interior, never the mountain
        // placeholder (HASAN, 2026-12-06).
        $response->assertSee('images/interior-living-1.jpg', false);
        $response->assertDontSee('images/doors-careers.jpg', false);
    }

    public function test_doors_buyers_panel_uses_a_media_library_photograph_when_one_exists(): void
    {
        $media = Media::factory()->public()->create(['title' => 'Doors — Buyers']);

        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $response = $this->get('/')->assertOk();

        // The Media record's own image wins over the project cover.
        $response->assertSee(app(MediaUrlResolver::class)->url($media, 'medium'), false);
    }

    public function test_doors_buyers_panel_falls_back_to_a_published_project_cover(): void
    {
        $project = Project::factory()->published()->create();
        $media = Media::factory()->public()->create();
        $project->coverReference()->create([
            'media_id' => $media->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
            'sort_order' => 0,
        ]);

        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee(app(MediaUrlResolver::class)->url($media, 'medium'), false);
    }

    public function test_doors_section_renders_new_defaults_for_legacy_note_only_config(): void
    {
        // Rows seeded before the CMS rebuild only carry a note. The
        // renderer merges DoorsBlock::defaultConfig(), so they render
        // the new two-panel section without a seeder backfill.
        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Partners & Buyers');
        $response->assertSee('Find your next address');
        $response->assertSee('Partner with Borak');
        $response->assertDontSee('Careers');
    }

    public function test_doors_section_renders_cms_copy_from_config(): void
    {
        $config = $this->doorsConfig();
        $config['eyebrow'] = 'Custom eyebrow';
        $config['headline'] = 'Custom headline,<br>second line';
        $config['buyers']['headline'] = 'Custom buyers headline';
        $config['buyers']['description'] = 'Custom buyers description.';
        $config['buyers']['button_label'] = 'Custom buyers button';
        $config['landowners']['headline'] = 'Custom landowners headline';

        $this->makeHomepage([
            ['doors', $config],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Custom eyebrow');
        $response->assertSee('Custom headline,');
        $response->assertSee('second line');
        $response->assertSee('Custom buyers headline');
        $response->assertSee('Custom buyers description.');
        $response->assertSee('Custom buyers button');
        $response->assertSee('Custom landowners headline');
        $response->assertDontSee('Find your next address');
        $response->assertDontSee('Partner with Borak');
    }

    public function test_doors_section_pill_button_has_fill_rise_markup(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();
        $doors = $this->doorsSection($content);

        // Each card carries the pill button: fill span + rolling label
        // (two identical spans), driven by the card hover in CSS.
        $this->assertSame(2, substr_count($doors, 'doors-card__btn-fill'));
        $this->assertSame(2, substr_count($doors, 'doors-card__btn-label'));
        $this->assertSame(2, substr_count($doors, 'doors-card__img'));
        $this->assertSame(2, substr_count($doors, 'doors-card__overlay'));
    }

    public function test_doors_section_renders_without_javascript(): void
    {
        // The no-JS fallback is structural: both panels are present,
        // equal width, with their headlines and calls to action in the
        // server markup — and there is no accordion JS to miss.
        $this->makeHomepage([
            ['doors', $this->doorsConfig()],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();
        $doors = $this->doorsSection($content);

        $this->assertStringContainsString('Find your next address', strip_tags($doors));
        $this->assertStringContainsString('Partner with Borak', strip_tags($doors));
        $this->assertStringNotContainsString('door--active', $doors);
        $this->assertStringNotContainsString('door--dimmed', $doors);
        $this->assertStringNotContainsString('data-doors', $doors);
    }

    public function test_doors_section_is_hidden_when_its_block_is_disabled(): void
    {
        $this->makeHomepage([
            ['doors', $this->doorsConfig(), false],
        ]);

        $this->get('/')->assertOk()->assertDontSee('id="doors"', false);
    }

    private function doorsConfig(): array
    {
        return (new DoorsBlock())->defaultConfig();
    }

    private function doorsSection(string $content): string
    {
        $start = strpos($content, 'id="doors"');

        $this->assertNotFalse($start, 'The doors section did not render.');

        $start = strrpos(substr($content, 0, $start), '<section');

        $this->assertNotFalse($start, 'The doors section tag did not render.');

        $end = strpos($content, '</section>', $start);

        $this->assertNotFalse($end);

        return substr($content, $start, $end - $start);
    }

    private function makeHomepage(array $blockConfigs): Page
    {
        $page = Page::factory()->published()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'excerpt' => 'Homepage excerpt.',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        foreach (array_values($blockConfigs) as $index => $blockConfig) {
            [$type, $config] = $blockConfig;

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $config,
                'is_enabled' => $blockConfig[2] ?? true,
            ]);
        }

        return $page->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function projectGridConfig(): array
    {
        return [
            'source' => 'featured',
            'eyebrow' => 'Featured projects',
            'heading' => 'Signature developments',
            'limit' => 6,
            'show_excerpt' => false,
            'show_view_all' => true,
            'view_all_label' => 'View all projects',
            'view_all_url' => '/projects',
        ];
    }
}
