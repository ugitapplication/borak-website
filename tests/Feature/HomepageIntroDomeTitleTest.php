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

    public function test_homepage_renders_the_pin_stage_and_spacer(): void
    {
        $this->createHomepageWithIntro('Curved dome eyebrow');

        $html = $this->get('/')->assertOk()->getContent();

        // The sticky stage wraps the dome title + copy; the spacer is
        // the pin length (80vh once .intro-era--js engages on desktop).
        // The --js class itself is added by the blade's script at
        // runtime, so it is not in the server HTML. The pin driver
        // must be on the intro section itself, not just somewhere on
        // the page (the hero already carries it).
        $this->assertStringContainsString('intro-era__sticky', $html);
        $this->assertStringContainsString('intro-era__spacer', $html);
        $this->assertMatchesRegularExpression('/<section[^>]*intro-era[^>]*data-pinned-progress/', $html);
    }

    public function test_dome_title_blade_css_and_js_markers(): void
    {
        $blade = (string) file_get_contents(base_path('resources/views/pages/blocks/intro-era.blade.php'));

        $this->assertStringContainsString('data-dome-title', $blade);
        $this->assertStringContainsString('textPath', $blade);
        $this->assertStringContainsString("config['eyebrow']", $blade);

        // Pin (ERA cover, 2026-12-05): the section carries the pin
        // driver, the content sits in a sticky stage, the spacer is
        // the pin length, and the --js class is gated to desktop
        // with motion allowed — mobile and reduced motion stay
        // entry-driven.
        $this->assertStringContainsString('data-pinned-progress', $blade);
        $this->assertStringContainsString('intro-era__sticky', $blade);
        $this->assertStringContainsString('intro-era__spacer', $blade);
        $this->assertStringContainsString('intro-era--js', $blade);
        $this->assertStringContainsString('(min-width: 1024px)', $blade);
        $this->assertStringContainsString('prefers-reduced-motion', $blade);

        $searchBlade = (string) file_get_contents(base_path('resources/views/pages/blocks/property-search.blade.php'));

        $this->assertStringNotContainsString('hero-era-arch', $searchBlade);
        $this->assertStringContainsString('pt-10', $searchBlade);

        $css = (string) file_get_contents(base_path('resources/css/design-system/motion.css'));

        $this->assertStringContainsString('.intro-dome-title', $css);
        $this->assertStringNotContainsString('.hero-era-arch', $css);

        // Mobile title since 2026-12-05: the curved title shows on
        // mobile too, at a smaller size so its arc stays shallow
        // enough to clear the content (never display: none again).
        $this->assertStringContainsString('clamp(1.75rem, 7vw, 2.5rem)', $css);
        $this->assertStringNotContainsString('.intro-dome-title {'."\n        display: none;", $css);

        // Later exit on mobile since 2026-12-05: the title holds full
        // opacity until the dome is nearly flat (arch 0.15), then
        // fades quickly, instead of starting to fade halfway up.
        $this->assertStringContainsString('--dome-o: clamp(0, calc(var(--arch, 0) / 0.15), 1);', $css);

        // Title exit: full opacity until the dome is mostly flat
        // (arch 0.35), then a quick fade with a small rise.
        $this->assertStringContainsString('--dome-o', $css);
        $this->assertStringContainsString('/ 0.35', $css);

        // Pin rules: sticky stage + 80vh spacer, desktop only.
        $this->assertStringContainsString('.intro-era--js', $css);
        $this->assertStringContainsString('.intro-era__sticky', $css);
        $this->assertStringContainsString('height: 80vh', $css);

        $js = (string) file_get_contents(base_path('resources/js/app.js'));

        $this->assertStringContainsString('updateDomeTitle', $js);
        $this->assertStringContainsString('data-dome-title', $js);

        // Arch driver engagement (mobile dome-freeze fix, 2026-12-05):
        // the pin driver applies only when the pin layout is engaged
        // (a `--js` class); without it the section must use the entry
        // driver, or the dome stays frozen full through the whole
        // entry on mobile.
        $this->assertStringContainsString("endsWith('--js')", $js);
        $this->assertStringContainsString('pinEngaged', $js);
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
