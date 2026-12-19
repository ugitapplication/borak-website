<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * ERA port Phase 2 (Hero): the pinned ERA hero replaces the Direction B
 * hero on the homepage — mask-rise H1, day/night tabs, hotspot pins
 * with cards, Explore button to the projects list, arch wipe into the
 * search strip. The legacy `hero` block stays registered (other pages)
 * and remains the registry fallback.
 */
class HomepageHeroEraTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_hero_renders_the_borak_real_estate_headline_with_mask_reveal(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-hero-era', $html);
        $this->assertStringContainsString('data-pinned-progress', $html);
        $this->assertStringContainsString('data-word-reveal', $html);
        $this->assertStringContainsString('>BORAK<', $html);
        $this->assertStringContainsString('>REAL<', $html);
        $this->assertStringContainsString('>ESTATE<', $html);
        // The script word is gone: Bangladesh is not part of the company
        // name, so it must not read as part of the hero lockup. The
        // loader renders on the same page, so this also covers its copy.
        $this->assertStringNotContainsString('>Bangladesh<', $html);
        $this->assertStringContainsString('A place', $html);
        $this->assertStringContainsString('to call your own', $html);
        $this->assertStringContainsString('data-header-theme="dark"', $html);
    }

    public function test_hero_uses_the_bundled_park_valley_photograph(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        // The 2400px Park Valley photograph, not the template's ERA
        // renders (hero_day.png / hero_night.png show the ERA site in
        // Spain) and not the old low-res photo.
        $this->assertStringContainsString('park-valley-day.jpg', $html);
        $this->assertStringContainsString('width="2400"', $html);
        $this->assertStringNotContainsString('hero_day.png', $html);
        $this->assertStringNotContainsString('hero_night.png', $html);
    }

    public function test_day_night_tabs_are_links_not_a_switch(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        // Exactly like the live ERA site: BY DAY / BY NIGHT are links
        // inside the sub-headline, not a toggle switch.
        $this->assertStringContainsString('data-hero-daynight="day"', $html);
        $this->assertStringContainsString('data-hero-daynight="night"', $html);
        $this->assertStringContainsString('>BY DAY<', $html);
        $this->assertStringContainsString('>BY NIGHT<', $html);
        $this->assertStringContainsString('hero-era__night-tint', $html);
        $this->assertStringContainsString('hero-era__night-glow', $html);
        $this->assertStringContainsString('aria-selected="true"', $html);
        $this->assertStringContainsString('aria-selected="false"', $html);
    }

    public function test_hotspot_pins_open_cards_with_text_and_no_decor_overlay(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        foreach (['crafted', 'light', 'sanctuary'] as $id) {
            $this->assertStringContainsString('data-hero-pin="'.$id.'"', $html);
            $this->assertStringContainsString('data-hero-tip="'.$id.'"', $html);
        }

        $this->assertStringContainsString('Crafted to Endure', $html);
        $this->assertStringContainsString('Light &amp; Flow', $html);
        $this->assertStringContainsString('Your Private Sanctuary', $html);
        $this->assertStringContainsString('Bangladesh National Building Code', $html);

        // Template bug #2: the .decor ::after opaque layer painted over
        // the card text. It must not exist in the hero markup.
        $this->assertStringNotContainsString('class="decor"', $html);
    }

    public function test_explore_button_links_to_the_projects_list(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('projects.index').'"', $html);
        $this->assertStringContainsString('Explore our', $html);
        $this->assertStringNotContainsString('#portfolio', $html);
    }

    public function test_era_hero_wins_over_the_legacy_direction_b_hero(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        // The legacy hero block is still on the page (registry fallback),
        // but the ERA hero renders instead of it.
        $this->assertStringContainsString('data-hero-era', $html);
        $this->assertStringNotContainsString('Built for life.', $html);
    }

    public function test_search_strip_is_flat_topped(): void
    {
        $this->createHomepageWithHeroEra();

        $html = $this->get('/')->assertOk()->getContent();

        // Flat-topped since 2026-12-05: the arched panel read as a
        // fixed white dome, so the arch went — the intro dome below
        // carries the ERA arch alone.
        $this->assertStringNotContainsString('hero-era-arch', $html);
        $this->assertStringContainsString('role="search"', $html);

        // Navy field (the reference template: the dome rises over a
        // navy --brand field). The strip is full-width navy; the
        // white pill sits inside a centred container within it.
        $searchBlade = (string) file_get_contents(base_path('resources/views/pages/blocks/property-search.blade.php'));

        $this->assertStringContainsString('bg-era-navy-deep', $searchBlade);
        $this->assertStringContainsString('<div class="site-container">', $searchBlade);
        $this->assertMatchesRegularExpression('/<section[^>]*bg-era-navy-deep[^>]*>/', $html);

        // Spacing: pb-40 balances the navy above (40px, pt-10) and
        // below (160px minus the intro's 120px overlap) the pill;
        // the -mt-16 overlap is desktop-only, so the strip never
        // covers the hero's EXPLORE button on mobile.
        $this->assertStringContainsString('pb-40', $searchBlade);
        $this->assertStringContainsString('lg:-mt-16', $searchBlade);
    }

    public function test_night_photograph_crossfades_when_a_dusk_media_exists(): void
    {
        $this->createHomepageWithHeroEra();

        Media::factory()->public()->create(['title' => 'Homepage — Hero Night']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('has-night-image', $html);
        $this->assertStringContainsString('hero-era__img--night', $html);
    }

    public function test_night_photograph_from_the_block_config_wins_over_the_titled_library_image(): void
    {
        $configured = Media::factory()->public()->create(['title' => 'Night picked in the hero block']);
        $titled = Media::factory()->public()->create(['title' => 'Homepage — Hero Night']);

        $this->createHomepageWithHeroEra(['night_media_id' => $configured->getKey()]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('has-night-image', $html);
        $this->assertStringContainsString('hero-era__img--night', $html);
        // Original URLs carry the media path, so the picked photo wins
        // over the titled library image.
        $this->assertStringContainsString($configured->path, $html);
        $this->assertStringNotContainsString($titled->path, $html);
    }

    public function test_hero_day_image_loads_the_original_file(): void
    {
        $day = Media::factory()->public()->create(['width' => 3000, 'height' => 1503]);

        $this->createHomepageWithHeroEra(['background_media_id' => $day->getKey()]);

        $html = $this->get('/')->assertOk()->getContent();

        preg_match('/<img[^>]*hero-era__img--day[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'The hero day image was not rendered.');
        $img = $matches[0];

        // The original file, not a resized variant: no srcset, no
        // variant path anywhere on the tag.
        $this->assertStringContainsString($day->path, $img);
        $this->assertStringNotContainsString('srcset=', $img);
        $this->assertStringNotContainsString('media/variants', $img);
        $this->assertStringContainsString('width="3000"', $img);
        $this->assertStringContainsString('height="1503"', $img);
        $this->assertStringContainsString('loading="eager"', $img);
        $this->assertStringContainsString('fetchpriority="high"', $img);
    }

    public function test_hero_night_image_loads_the_original_file(): void
    {
        $night = Media::factory()->public()->create(['width' => 3000, 'height' => 1503]);

        $this->createHomepageWithHeroEra(['night_media_id' => $night->getKey()]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('has-night-image', $html);

        preg_match('/<img[^>]*hero-era__img--night[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'The hero night image was not rendered.');
        $img = $matches[0];

        $this->assertStringContainsString($night->path, $img);
        $this->assertStringNotContainsString('srcset=', $img);
        $this->assertStringNotContainsString('media/variants', $img);
        $this->assertStringContainsString('width="3000"', $img);
        $this->assertStringContainsString('height="1503"', $img);
        $this->assertStringContainsString('loading="lazy"', $img);
    }

    public function test_hotspot_pins_come_from_the_block_config(): void
    {
        $this->createHomepageWithHeroEra(['tips' => [
            ['id' => 'edited', 'x' => 20, 'y' => 30, 'title' => 'Edited pin title', 'text' => 'Edited pin text.'],
        ]]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-hero-pin="edited"', $html);
        $this->assertStringContainsString('data-hero-tip="edited"', $html);
        $this->assertStringContainsString('Edited pin title', $html);
        $this->assertStringContainsString('Edited pin text.', $html);
        $this->assertStringContainsString('left: 20%; top: 30%;', $html);
        $this->assertStringNotContainsString('Crafted to Endure', $html);
    }

    public function test_empty_tips_renders_no_pins(): void
    {
        $this->createHomepageWithHeroEra(['tips' => []]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-hero-pin=', $html);
        $this->assertStringNotContainsString('data-hero-tip=', $html);
    }

    private function createHomepageWithHeroEra(array $heroConfig = []): void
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
            'block_type' => 'hero-era',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => array_merge([
                'background_media_id' => null,
                'night_media_id' => null,
                'note' => null,
            ], $heroConfig),
            'label' => 'hero-era',
            'is_enabled' => true,
        ]);

        // The legacy Direction B hero stays enabled on the page: the
        // registry must prefer the ERA hero over it.
        $page->blocks()->create([
            'block_type' => 'hero',
            'sort_order' => 1,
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

        $page->blocks()->create([
            'block_type' => 'property_search',
            'sort_order' => 2,
            'schema_version' => 1,
            'config' => [],
            'label' => 'search',
            'is_enabled' => true,
        ]);
    }
}
