<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\Blocks\Types\IntroEraBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Intro dome title (ERA, 2026-12-05).
 *
 * The intro's CMS eyebrow renders curved along the dome's top edge —
 * the live ERA site's "THREE REASONS TO CHOOSE ERA" on its Benefits
 * dome — drawn by JS from the same --arch that flattens the dome.
 * The title never flattens: as --arch → 0 it fades out and the plain
 * eyebrow in the copy takes over. The search strip is flat-topped
 * now: its arched panel read as a fixed white dome, so the arch
 * went and the intro dome carries the ERA arch alone.
 */
class HomepageIntroDomeTitleTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_homepage_renders_the_cms_eyebrow_curved_on_the_dome(): void
    {
        $this->createHomepageWithIntro('Curved dome eyebrow');

        $html = $this->get('/')->assertOk()->getContent();

        // The dome title is an aria-hidden SVG: the plain eyebrow is
        // the accessible text. The text comes from the block config,
        // never from a literal in the blade.
        $this->assertStringContainsString('data-dome-title', $html);
        $this->assertStringContainsString('Curved dome eyebrow', $html);
        $this->assertMatchesRegularExpression('/<svg[^>]*data-dome-title[^>]*aria-hidden="true"/', $html);
        $this->assertStringContainsString('<textPath', $html);

        // The path the textPath points at exists (JS fills its `d`).
        $this->assertMatchesRegularExpression('/<path id="intro-dome-title-path-[^"]+" d=""/', $html);

        // The plain eyebrow still renders in the copy — it takes over
        // once the dome flattens and the curved title fades out.
        $this->assertStringContainsString('intro-eyebrow', $html);
    }

    public function test_no_dome_title_without_an_eyebrow(): void
    {
        $this->createHomepageWithIntro(null);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-dome-title', $html);
        $this->assertStringNotContainsString('intro-dome-title', $html);
    }

    public function test_search_strip_is_flat_topped(): void
    {
        $this->createHomepageWithIntro('Curved dome eyebrow');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('hero-era-arch', $html);
        $this->assertStringContainsString('role="search"', $html);
    }

    public function test_dome_title_blade_css_and_js_markers(): void
    {
        $blade = (string) file_get_contents(base_path('resources/views/pages/blocks/intro-era.blade.php'));

        $this->assertStringContainsString('data-dome-title', $blade);
        $this->assertStringContainsString('textPath', $blade);
        $this->assertStringContainsString("config['eyebrow']", $blade);

        $searchBlade = (string) file_get_contents(base_path('resources/views/pages/blocks/property-search.blade.php'));

        $this->assertStringNotContainsString('hero-era-arch', $searchBlade);
        $this->assertStringContainsString('pt-10', $searchBlade);

        $css = (string) file_get_contents(base_path('resources/css/design-system/motion.css'));

        $this->assertStringContainsString('.intro-dome-title', $css);
        $this->assertStringNotContainsString('.hero-era-arch', $css);

        $js = (string) file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString('updateDomeTitle', $js);
        $this->assertStringContainsString('data-dome-title', $js);
    }

    private function createHomepageWithIntro(?string $eyebrow): Page
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $introConfig = (new IntroEraBlock)->defaultConfig();
        $introConfig['eyebrow'] = $eyebrow;

        $blocks = [
            ['block_type' => 'hero-era', 'config' => ['background_media_id' => null, 'note' => null]],
            ['block_type' => 'property_search', 'config' => []],
            ['block_type' => 'intro-era', 'config' => $introConfig],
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
