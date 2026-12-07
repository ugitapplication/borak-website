<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use App\Models\Page;
use Database\Seeders\NavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationKeyTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_header_inline_links_follow_keys_not_labels(): void
    {
        $about = Page::factory()->published()->create(['slug' => 'about-us']);

        NavigationItem::factory()->create([
            'label' => 'Our Projects',
            'key' => 'projects',
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->forPage($about)->create([
            'label' => 'Company',
            'key' => 'about-us',
            'sort_order' => 20,
        ]);
        NavigationItem::factory()->create([
            'label' => 'Projects',
            'key' => null,
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 30,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $primary = Str::betweenFirst(Str::before($html, '<main'), 'aria-label="Primary"', '</nav>');

        $this->assertStringContainsString('<span class="roll__t">Our Projects</span>', $primary);
        $this->assertStringContainsString('<span class="roll__t">Company</span>', $primary);
        $this->assertStringNotContainsString('<span class="roll__t">Projects</span>', $primary);
    }

    public function test_header_inline_links_fall_back_to_url_for_unkeyed_roots(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);

        NavigationItem::factory()->create([
            'label' => 'Projects',
            'key' => null,
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->create([
            'label' => 'About Us',
            'key' => null,
            'page_id' => null,
            'url' => '/about-us',
            'sort_order' => 20,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $primary = Str::betweenFirst(Str::before($html, '<main'), 'aria-label="Primary"', '</nav>');

        $this->assertStringContainsString('<span class="roll__t">Projects</span>', $primary);
        $this->assertStringContainsString('<span class="roll__t">About Us</span>', $primary);
    }

    public function test_footer_groups_follow_keys_not_labels(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);
        $privacy = Page::factory()->published()->create(['slug' => 'privacy']);

        $company = NavigationItem::factory()->footer()->create([
            'label' => 'About Borak',
            'key' => 'company',
            'page_id' => null,
            'url' => '/about-us',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->footer()->childOf($company)->create([
            'label' => 'Company profile',
            'page_id' => null,
            'url' => '/about-us',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Our Work',
            'key' => 'footer-projects',
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 20,
        ]);
        $investors = NavigationItem::factory()->footer()->create([
            'label' => 'For Investors',
            'key' => 'footer-investors',
            'page_id' => null,
            'url' => '/investors',
            'sort_order' => 30,
        ]);
        NavigationItem::factory()->footer()->childOf($investors)->create([
            'label' => 'Financial Results',
            'page_id' => null,
            'url' => '/investors/financials',
            'sort_order' => 10,
        ]);
        $governance = NavigationItem::factory()->footer()->create([
            'label' => 'Oversight',
            'key' => 'footer-governance',
            'page_id' => null,
            'url' => '/governance',
            'sort_order' => 40,
        ]);
        NavigationItem::factory()->footer()->childOf($governance)->create([
            'label' => 'Committees',
            'page_id' => null,
            'url' => '/governance/committees',
            'sort_order' => 10,
        ]);
        $legal = NavigationItem::factory()->footer()->forPage($privacy)->create([
            'label' => 'Legal Stuff',
            'key' => 'legal',
            'sort_order' => 50,
        ]);
        NavigationItem::factory()->footer()->childOf($legal)->forPage($privacy)->create([
            'label' => 'Privacy',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Careers',
            'key' => null,
            'page_id' => null,
            'url' => '/careers',
            'sort_order' => 60,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $footer = Str::after($html, '<footer');

        foreach (['Company', 'Projects', 'Investors', 'Governance', 'Legal'] as $heading) {
            $this->assertStringContainsString(
                '<h2 class="site-footer__heading">'.$heading.'</h2>',
                $footer,
            );
        }

        $this->assertOrderedIn($footer, [
            '<h2 class="site-footer__heading">Company</h2>',
            'Company profile',
            '<h2 class="site-footer__heading">Projects</h2>',
            'Our Work',
            '<h2 class="site-footer__heading">Investors</h2>',
            'Financial Results',
            '<h2 class="site-footer__heading">Governance</h2>',
            'Committees',
            '<h2 class="site-footer__heading">Legal</h2>',
            'Privacy',
        ]);

        // The unkeyed root falls back to Legal, and only there.
        $legalPosition = strpos($footer, '<h2 class="site-footer__heading">Legal</h2>');
        $careersPosition = strpos($footer, 'Careers');
        $this->assertNotFalse($legalPosition);
        $this->assertNotFalse($careersPosition);
        $this->assertLessThan($careersPosition, $legalPosition);

        // Renamed roots with children render their children, not their
        // own label, so the old label text is gone from the footer.
        $this->assertStringNotContainsString('About Borak', $footer);
        $this->assertStringNotContainsString('For Investors', $footer);
        $this->assertStringNotContainsString('Oversight', $footer);
        $this->assertStringNotContainsString('Legal Stuff', $footer);
    }

    public function test_backfill_assigns_keys_by_location_and_url(): void
    {
        $about = Page::factory()->published()->create(['slug' => 'about-us']);
        $privacy = Page::factory()->published()->create(['slug' => 'privacy']);

        $firstProjects = NavigationItem::factory()->create([
            'label' => 'Projects',
            'key' => null,
            'page_id' => null,
            'url' => '/projects',
        ]);
        $duplicateProjects = NavigationItem::factory()->create([
            'label' => 'Projects copy',
            'key' => null,
            'page_id' => null,
            'url' => '/projects',
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Projects',
            'key' => null,
            'page_id' => null,
            'url' => '/projects',
        ]);
        NavigationItem::factory()->forPage($about)->create([
            'label' => 'About Us',
            'key' => null,
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Company',
            'key' => null,
            'page_id' => null,
            'url' => '/about-us',
        ]);
        NavigationItem::factory()->create([
            'label' => 'Investors',
            'key' => null,
            'page_id' => null,
            'url' => '/investors',
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Investors',
            'key' => null,
            'page_id' => null,
            'url' => '/investors',
        ]);
        NavigationItem::factory()->create([
            'label' => 'Governance',
            'key' => null,
            'page_id' => null,
            'url' => '/governance',
        ]);
        NavigationItem::factory()->footer()->create([
            'label' => 'Governance',
            'key' => null,
            'page_id' => null,
            'url' => '/governance',
        ]);
        NavigationItem::factory()->footer()->forPage($privacy)->create([
            'label' => 'Legal',
            'key' => null,
        ]);
        $home = NavigationItem::factory()->create([
            'label' => 'Home',
            'key' => null,
            'page_id' => null,
            'url' => '/',
        ]);

        $migration = require database_path('migrations/2026_12_07_085646_add_key_to_navigation_items_table.php');
        $migration->up();
        $migration->up();

        $this->assertSame('projects', $firstProjects->fresh()->key);
        $this->assertNull($duplicateProjects->fresh()->key);
        $this->assertSame('footer-projects', $this->keyOf('footer', '/projects'));
        $this->assertSame('about-us', $this->keyOf('header', null, $about->getKey()));
        $this->assertSame('company', $this->keyOf('footer', '/about-us'));
        $this->assertSame('investors', $this->keyOf('header', '/investors'));
        $this->assertSame('footer-investors', $this->keyOf('footer', '/investors'));
        $this->assertSame('governance', $this->keyOf('header', '/governance'));
        $this->assertSame('footer-governance', $this->keyOf('footer', '/governance'));
        $this->assertSame('legal', $this->keyOf('footer', null, $privacy->getKey()));

        // Admin-added rows keep a NULL key.
        $this->assertNull($home->fresh()->key);

        // Each key is assigned exactly once.
        foreach (['projects', 'footer-projects', 'about-us', 'company', 'investors', 'footer-investors', 'governance', 'footer-governance', 'legal'] as $key) {
            $this->assertSame(1, NavigationItem::query()->where('key', $key)->count());
        }
    }

    public function test_seeder_creates_keyed_rows_on_a_fresh_database(): void
    {
        NavigationItem::factory()->create([
            'label' => 'Home',
            'key' => null,
            'page_id' => null,
            'url' => '/',
        ]);

        $this->seed(NavigationSeeder::class);

        $expected = [
            'projects' => ['header', '/projects'],
            'about-us' => ['header', '/about-us'],
            'investors' => ['header', '/investors'],
            'governance' => ['header', '/governance'],
            'company' => ['footer', '/about-us'],
            'footer-projects' => ['footer', '/projects'],
            'footer-investors' => ['footer', '/investors'],
            'footer-governance' => ['footer', '/governance'],
        ];

        foreach ($expected as $key => [$location, $url]) {
            $row = NavigationItem::query()
                ->where('key', $key)
                ->where('location', $location)
                ->firstOrFail();

            $this->assertSame($url, $row->url ?? $row->resolvedUrl());
        }

        $this->assertSame(1, NavigationItem::query()->where('key', 'projects')->count());
        $this->assertNull(NavigationItem::query()->where('label', 'Home')->firstOrFail()->key);
    }

    private function keyOf(string $location, ?string $url, ?int $pageId = null): ?string
    {
        $query = NavigationItem::query()
            ->where('location', $location)
            ->whereNull('parent_id');

        if ($url !== null) {
            $query->where('url', $url);
        } else {
            $query->where('page_id', $pageId);
        }

        return $query->firstOrFail()->key;
    }

    /** @param array<int, string> $needles */
    private function assertOrderedIn(string $haystack, array $needles): void
    {
        $previous = -1;

        foreach ($needles as $needle) {
            $position = strpos($haystack, $needle);

            $this->assertNotFalse($position, "Expected to find [{$needle}] in the footer.");
            $this->assertGreaterThan($previous, $position);
            $previous = $position;
        }
    }
}
