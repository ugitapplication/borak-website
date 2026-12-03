<?php

namespace Tests\Feature\Pages;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageHeroTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_hero_renders_tower_mark_and_word_masked_headline(): void
    {
        $this->makeHomepage([
            ['hero', $this->heroConfig('Building Homes for Generations')],
        ]);

        $response = $this->get('/')->assertOk();

        // Tower mark: the extracted tower SVG renders above the eyebrow.
        $response->assertSee('hero-tower', false);
        // Headline: every word rises from behind its own mask.
        $response->assertSee('data-word-reveal', false);
        $response->assertSee('word-mask', false);
        // The full heading still reads as one statement (tags stripped).
        $response->assertSeeText('Building Homes for Generations');
        // The word "for" keeps its light-italic treatment.
        $response->assertSee('<em class="font-light italic text-brand-300">for</em>', false);
    }

    public function test_hero_with_no_image_keeps_full_viewport_dark_stage(): void
    {
        $this->makeHomepage([
            ['hero', $this->heroConfig('No Image Hero Heading')],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeText('No Image Hero Heading');
        $response->assertSee('hero-tower', false);
        // No flat light band: the stage stays dark and full-viewport.
        $response->assertSee('min-h-[100svh] overflow-hidden bg-surface-dark text-on-dark', false);
        // No photograph markup at all.
        $response->assertDontSee('data-hero-photo', false);
    }

    public function test_hero_with_image_is_decode_gated_and_parallax_ready(): void
    {
        $media = Media::factory()->public()->create();

        $this->makeHomepage([
            ['hero', array_merge($this->heroConfig('Photo Hero Heading'), [
                'background_media_id' => $media->getKey(),
            ])],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeText('Photo Hero Heading');
        $response->assertSee('hero-tower', false);
        // The photograph waits for decode before its zoom starts, and
        // drifts against the scroll inside its parallax wrapper.
        $response->assertSee('data-hero-photo', false);
        $response->assertSee('data-parallax="0.08"', false);
        // The scroll cue hands over to the search section below.
        $response->assertSee('hero-scroll-cue', false);
    }

    public function test_hero_headline_and_tower_render_without_javascript(): void
    {
        // The no-JS fallback is structural: the words and the tower paths
        // are in the server markup, never hidden without the html.js gate.
        $this->makeHomepage([
            ['hero', $this->heroConfig('Still Readable Heading')],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Still Readable Heading', strip_tags($content));
        $this->assertStringContainsString('hero-tower', $content);

        // The tower SVG carries all 52 tower paths of the logo.
        preg_match('/<svg class="hero-tower".*?<\/svg>/s', $content, $matches);
        $this->assertNotEmpty($matches, 'Tower SVG is missing from the hero.');
        $this->assertSame(52, substr_count($matches[0], '<path'));

        // Regression: the paths keep the logo's potrace coordinates
        // (y-up, up to ~2470). Without the logo's own transform mapping
        // them into the 33x97 viewBox, every path falls outside it and
        // the tower renders empty.
        $this->assertStringContainsString('translate(0,97) scale(0.03927,-0.03927)', $matches[0]);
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
    private function heroConfig(string $heading): array
    {
        return [
            'eyebrow' => null,
            'heading' => $heading,
            'description' => null,
            'background_media_id' => null,
            'cta_label' => null,
            'cta_url' => null,
            'align' => 'left',
        ];
    }
}
