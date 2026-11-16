<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationRenderingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_header_and_footer_render_separate_database_menus(): void
    {
        $about = Page::factory()->published()->create(['title' => 'About Us', 'slug' => 'about-us']);
        $privacy = Page::factory()->published()->create(['title' => 'Privacy', 'slug' => 'privacy']);

        NavigationItem::factory()->forPage($about)->create(['label' => 'About Us', 'sort_order' => 10]);
        NavigationItem::factory()->forPage($privacy)->footer()->create(['label' => 'Privacy', 'sort_order' => 10]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');
        $footer = Str::after($html, '<footer');

        $this->assertStringContainsString('aria-label="Primary"', $header);
        $this->assertStringContainsString('About Us', $header);
        $this->assertStringNotContainsString('Privacy', $header);

        $this->assertStringContainsString('aria-label="Footer"', $footer);
        $this->assertStringContainsString('Privacy', $footer);
        $this->assertStringNotContainsString('About Us', $footer);
    }

    public function test_items_render_in_stable_hierarchical_order(): void
    {
        $about = Page::factory()->published()->create(['slug' => 'about-us']);
        $landOwners = Page::factory()->published()->create(['slug' => 'land-owners']);

        $root = NavigationItem::factory()->forPage($about)->create(['label' => 'About Us', 'sort_order' => 10]);
        $child = NavigationItem::factory()->childOf($root)->create(['label' => 'Leadership', 'sort_order' => 10]);
        NavigationItem::factory()->childOf($child)->create(['label' => 'Board', 'sort_order' => 10]);
        NavigationItem::factory()->forPage($landOwners)->create(['label' => 'Land Owners', 'sort_order' => 20]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $aboutPosition = strpos($header, 'About Us');
        $leadershipPosition = strpos($header, 'Leadership');
        $boardPosition = strpos($header, 'Board');
        $landOwnersPosition = strpos($header, 'Land Owners');

        $this->assertNotFalse($aboutPosition);
        $this->assertNotFalse($leadershipPosition);
        $this->assertNotFalse($boardPosition);
        $this->assertNotFalse($landOwnersPosition);

        $this->assertLessThan($leadershipPosition, $aboutPosition);
        $this->assertLessThan($boardPosition, $leadershipPosition);
        $this->assertLessThan($landOwnersPosition, $boardPosition);
    }

    public function test_inactive_items_and_unpublished_page_links_are_hidden(): void
    {
        $about = Page::factory()->published()->create(['slug' => 'about-us']);
        $draft = Page::factory()->create(['title' => 'Secret Project', 'slug' => 'secret-project']);

        NavigationItem::factory()->forPage($about)->create(['label' => 'About Us', 'sort_order' => 10]);
        NavigationItem::factory()->forPage($about)->inactive()->create(['label' => 'Hidden Item', 'sort_order' => 20]);
        NavigationItem::factory()->forPage($draft)->create(['label' => 'Draft Link', 'sort_order' => 30]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('About Us', $header);
        $this->assertStringNotContainsString('Hidden Item', $header);
        $this->assertStringNotContainsString('Draft Link', $header);
    }

    public function test_inactive_parent_hides_its_children(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'about-us']);

        $parent = NavigationItem::factory()->forPage($page)->inactive()->create(['label' => 'Hidden Parent']);
        NavigationItem::factory()->childOf($parent)->create(['label' => 'Hidden Child']);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringNotContainsString('Hidden Parent', $header);
        $this->assertStringNotContainsString('Hidden Child', $header);
        $this->assertStringNotContainsString('aria-label="Primary"', $header);
    }

    public function test_external_links_respect_the_target_and_rel_attributes(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);

        NavigationItem::factory()->external('https://example.com/investors')->create([
            'label' => 'Investor Portal',
            'target' => NavigationItem::TARGET_BLANK,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('href="https://example.com/investors"', $header);
        $this->assertStringContainsString('target="_blank"', $header);
        $this->assertStringContainsString('rel="noopener noreferrer"', $header);
        $this->assertStringContainsString('(opens in a new tab)', $header);
    }

    public function test_homepage_menu_item_points_at_the_site_root(): void
    {
        $home = Page::factory()->published()->create([
            'title' => 'Home',
            'slug' => 'home',
            'content' => '<p>Homepage body.</p>',
        ]);

        NavigationItem::factory()->forPage($home)->create(['label' => 'Home', 'sort_order' => 5]);

        $html = $this->get('/')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('href="'.url('/').'"', $header);
        $this->assertStringContainsString('aria-current="page"', $header);
        $this->assertStringNotContainsString('href="'.url('/home').'"', $header);
    }

    public function test_navigation_chrome_is_absent_when_no_items_are_visible(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringNotContainsString('aria-label="Primary"', $header);
        $this->assertStringNotContainsString('data-mobile-navigation-toggle', $header);
        $this->assertStringNotContainsString('aria-label="Footer"', Str::after($html, '<footer'));
    }
}
