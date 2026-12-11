<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use App\Models\Page;
use Database\Seeders\NavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class FooterRenderingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_footer_renders_brand_pills_regulatory_band_and_bottom_bar(): void
    {
        Page::factory()->published()->create(['title' => 'About Us', 'slug' => 'about-us']);
        $privacy = Page::factory()->published()->create(['title' => 'Privacy', 'slug' => 'privacy']);
        $terms = Page::factory()->create(['title' => 'Terms', 'slug' => 'terms']);

        $company = NavigationItem::factory()->footer()->create([
            'label' => 'Company',
            'key' => 'company',
            'page_id' => null,
            'url' => '/about-us',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->childOf($company)->create([
            'label' => 'Company profile',
            'page_id' => null,
            'url' => '/about-us',
            'sort_order' => 10,
        ]);

        $regulatory = NavigationItem::factory()->footer()->create([
            'label' => 'Regulatory & Government',
            'key' => 'regulatory',
            'page_id' => null,
            'url' => '/investors',
            'sort_order' => 60,
        ]);
        NavigationItem::factory()->childOf($regulatory)->external('https://new.dsebd.org')->create([
            'label' => 'DSE — Dhaka Stock Exchange',
            'sort_order' => 10,
            'target' => NavigationItem::TARGET_BLANK,
        ]);

        $legal = NavigationItem::factory()->footer()->forPage($privacy)->create([
            'label' => 'Legal',
            'key' => 'legal',
            'sort_order' => 50,
        ]);
        NavigationItem::factory()->childOf($legal)->forPage($privacy)->create([
            'label' => 'Privacy',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->childOf($legal)->forPage($terms)->create([
            'label' => 'Terms',
            'sort_order' => 20,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $footer = Str::after($html, '<footer');

        // Brand column: audience pills and the founding line.
        $this->assertStringContainsString('Since 1991', $footer);
        $this->assertStringContainsString('href="'.route('buyers.index').'"', $footer);
        $this->assertStringContainsString('For buyers', $footer);
        $this->assertStringContainsString('href="'.route('landowners.index').'"', $footer);
        $this->assertStringContainsString('For landowners', $footer);

        // Regulatory band: external link, new tab, roll label.
        $this->assertStringContainsString('Regulatory &amp; Government', $footer);
        $this->assertStringContainsString('href="https://new.dsebd.org"', $footer);
        $this->assertStringContainsString('target="_blank"', $footer);
        $this->assertStringContainsString('roll__t', $footer);

        // Bottom bar: group credit, published legal link, sitemap, to-top.
        $this->assertStringContainsString('A concern of Unique Group', $footer);
        $this->assertStringContainsString('Privacy', $footer);
        $this->assertStringContainsString('Sitemap', $footer);
        $this->assertStringContainsString('Back to top', $footer);

        // A draft legal page never renders as a footer link, and the
        // unverified IPO line is gone from the footer.
        $this->assertStringNotContainsString('Terms', $footer);
        $this->assertStringNotContainsString('IPO application/preparation is in progress.', $footer);
    }

    public function test_seeder_creates_regulatory_group_and_tidies_footer_groups(): void
    {
        foreach (['privacy', 'terms', 'cookies', 'accessibility'] as $slug) {
            Page::factory()->published()->create(['slug' => $slug]);
        }

        $this->seed(NavigationSeeder::class);
        $countAfterFirstRun = NavigationItem::query()->count();
        $this->seed(NavigationSeeder::class);

        // Re-running only adds missing rows: the second run adds nothing.
        $this->assertSame($countAfterFirstRun, NavigationItem::query()->count());

        $regulatory = NavigationItem::query()->where('key', 'regulatory')->firstOrFail();
        $regulatoryChildren = $regulatory->children()->ordered()->get();

        $this->assertCount(7, $regulatoryChildren);
        $this->assertSame(
            [
                'https://ebrs.rjsc.gov.bd/public/home',
                'https://www.sec.gov.bd/',
                'https://new.dsebd.org',
                'https://www.cse.com.bd/',
                'https://www.cdbl.com.bd/',
                'https://www.rajuk.gov.bd/',
                'https://www.rehab-bd.org/',
            ],
            $regulatoryChildren->pluck('url')->all(),
        );
        $this->assertTrue(
            $regulatoryChildren->every(
                fn (NavigationItem $item): bool => $item->opensInNewTab(),
            ),
        );

        $company = NavigationItem::query()->where('key', 'company')->firstOrFail();
        $this->assertSame(
            ['Company profile', 'Leadership', 'Careers', 'Contact'],
            $company->children()->ordered()->pluck('label')->all(),
        );

        $investors = NavigationItem::query()->where('key', 'footer-investors')->firstOrFail();
        $investorChildren = $investors->children()->ordered()->get();
        $this->assertSame(
            [
                'Investor relations',
                'Financial Results',
                'Annual Reports',
                'Shareholding',
                'Dividends',
                'Annual General Meetings',
                'IPO',
                'Disclosures',
            ],
            $investorChildren->pluck('label')->all(),
        );
        $this->assertNotContains('/investors/contact', $investorChildren->pluck('url')->all());

        $governance = NavigationItem::query()->where('key', 'footer-governance')->firstOrFail();
        $this->assertSame(
            ['Committees', 'Policies', 'Compliance', 'Code of Conduct'],
            $governance->children()->ordered()->pluck('label')->all(),
        );

        $legal = NavigationItem::query()->where('key', 'legal')->firstOrFail();
        $this->assertSame(
            ['Privacy', 'Terms', 'Cookies', 'Accessibility'],
            $legal->children()->ordered()->pluck('label')->all(),
        );
    }

    public function test_tidy_migration_removes_duplicate_and_restores_demo_order(): void
    {
        $investors = NavigationItem::factory()->footer()->create([
            'label' => 'Investors',
            'key' => 'footer-investors',
            'page_id' => null,
            'url' => '/investors',
            'sort_order' => 30,
        ]);

        // Rows as the previous seeder left them on an existing database.
        foreach ([
            ['Financial Results', '/investors/financials', 10],
            ['Annual Reports', '/investors/annual-reports', 20],
            ['Annual General Meetings', '/investors/agm', 30],
            ['Dividends', '/investors/dividends', 40],
            ['Shareholding', '/investors/shareholding', 50],
            ['IPO', '/investors/ipo', 60],
            ['Disclosures', '/investors/disclosures', 70],
            ['Contact', '/investors/contact', 80],
        ] as [$label, $url, $sortOrder]) {
            NavigationItem::factory()->childOf($investors)->create([
                'label' => $label,
                'page_id' => null,
                'url' => $url,
                'sort_order' => $sortOrder,
            ]);
        }

        $migration = require database_path('migrations/2026_12_11_120000_tidy_footer_navigation.php');
        $migration->up();
        // Safe to re-run after a half-applied failure.
        $migration->up();

        $children = $investors->children()->ordered()->get();

        $this->assertSame(
            [
                'Financial Results',
                'Annual Reports',
                'Shareholding',
                'Dividends',
                'Annual General Meetings',
                'IPO',
                'Disclosures',
            ],
            $children->pluck('label')->all(),
        );
        $this->assertNotContains('/investors/contact', $children->pluck('url')->all());

        // The duplicate is soft-deleted, not destroyed.
        $this->assertSame(
            1,
            NavigationItem::query()
                ->onlyTrashed()
                ->where('parent_id', $investors->getKey())
                ->where('url', '/investors/contact')
                ->count(),
        );
    }
}
