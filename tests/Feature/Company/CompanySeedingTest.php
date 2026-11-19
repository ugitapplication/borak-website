<?php

namespace Tests\Feature\Company;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\CompanyProfile;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageBlock;
use Database\Seeders\CompanyProfileSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\NavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_profile_seeder_creates_one_published_verified_profile(): void
    {
        $this->seed(CompanyProfileSeeder::class);

        $profile = CompanyProfile::query()->sole();

        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame('A real estate developer in Bangladesh', $profile->heading);
        $this->assertSame('1991-08-18', $profile->founded_on?->toDateString());
        $this->assertSame(1996, $profile->commercial_operations_year);
        $this->assertSame('2010-08-28', $profile->public_company_since?->toDateString());
        $this->assertCount(3, $profile->normalizedMilestones());
        $this->assertSame([], $profile->normalizedValues());

        $this->seed(CompanyProfileSeeder::class);

        $this->assertDatabaseCount('company_profiles', 1);
    }

    public function test_homepage_seeder_creates_a_published_blocks_homepage_without_overwriting_edits(): void
    {
        $this->seed(HomepageSeeder::class);

        $home = Page::query()->where('slug', 'home')->sole();

        $this->assertSame(PageStatus::Published, $home->status);
        $this->assertSame(Page::CONTENT_TYPE_BLOCKS, $home->content_type);
        $this->assertSame(
            ['hero', 'editorial', 'feature_list', 'leadership_grid', 'notice', 'cta'],
            $home->blocks()->pluck('block_type')->all(),
        );

        $hero = $home->blocks()->where('block_type', 'hero')->sole();
        $hero->update(['config' => array_merge($hero->config, ['heading' => 'Editor changed hero'])]);

        $this->seed(HomepageSeeder::class);

        $this->assertDatabaseCount('pages', 1);
        $this->assertSame(
            'Editor changed hero',
            PageBlock::query()->whereKey($hero->getKey())->sole()->config['heading'],
        );
        $this->assertSame(6, $home->blocks()->count());
    }

    public function test_navigation_seeder_replaces_legacy_company_links_without_duplicating_menus(): void
    {
        $legacyPage = Page::factory()->published()->create([
            'slug' => 'about-us',
            'title' => 'About Us',
        ]);

        NavigationItem::factory()->forPage($legacyPage)->create(['label' => 'About Us']);
        NavigationItem::factory()->external('/company-profile')->create(['label' => 'Legacy company profile']);

        $this->seed(NavigationSeeder::class);

        $this->assertDatabaseMissing('navigation_items', ['label' => 'About Us']);
        $this->assertDatabaseMissing('navigation_items', ['url' => '/company-profile']);

        $headerCompany = NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('label', 'Company')
            ->sole();

        $this->assertSame('/company', $headerCompany->url);
        $this->assertNull($headerCompany->page_id);
        $this->assertTrue($headerCompany->children()->where('label', 'Leadership')->where('url', '/company/leadership')->exists());

        foreach (['Projects' => '/projects', 'Contact' => '/contact'] as $label => $url) {
            $this->assertDatabaseHas('navigation_items', [
                'label' => $label,
                'url' => $url,
                'location' => NavigationItem::LOCATION_HEADER,
                'is_active' => true,
            ]);
        }

        $this->assertDatabaseMissing('navigation_items', ['label' => 'Sustainability']);

        $this->seed(NavigationSeeder::class);

        $this->assertSame(
            4,
            NavigationItem::query()->where('location', NavigationItem::LOCATION_HEADER)->count(),
        );
        $this->assertSame(
            4,
            NavigationItem::query()->where('location', NavigationItem::LOCATION_FOOTER)->count(),
        );
    }
}
