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

    public function test_navigation_seeder_never_deletes_or_overwrites_existing_rows_and_does_not_duplicate_on_rerun(): void
    {
        $legacyPage = Page::factory()->published()->create([
            'slug' => 'about-us',
            'title' => 'About Us',
        ]);

        $existingAbout = NavigationItem::factory()->forPage($legacyPage)->create(['label' => 'About Us']);
        $legacyLink = NavigationItem::factory()->external('/company-profile')->create(['label' => 'Legacy company profile']);

        $this->seed(NavigationSeeder::class);

        // Pre-existing rows survive the seeder: it never deletes a row
        // and never overwrites one, so an admin edit is never reverted.
        $this->assertDatabaseHas('navigation_items', ['id' => $existingAbout->getKey()]);
        $this->assertDatabaseHas('navigation_items', ['id' => $legacyLink->getKey()]);

        // The seeded structure is created with stable keys.
        $this->assertDatabaseHas('navigation_items', [
            'key' => 'about-us',
            'location' => NavigationItem::LOCATION_HEADER,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('navigation_items', [
            'key' => 'projects',
            'location' => NavigationItem::LOCATION_HEADER,
            'is_active' => true,
        ]);

        $headerCount = NavigationItem::query()->where('location', NavigationItem::LOCATION_HEADER)->count();
        $footerCount = NavigationItem::query()->where('location', NavigationItem::LOCATION_FOOTER)->count();

        $this->seed(NavigationSeeder::class);

        $this->assertSame($headerCount, NavigationItem::query()->where('location', NavigationItem::LOCATION_HEADER)->count());
        $this->assertSame($footerCount, NavigationItem::query()->where('location', NavigationItem::LOCATION_FOOTER)->count());
        $this->assertSame(1, NavigationItem::query()->where('key', 'about-us')->count());
        $this->assertDatabaseHas('navigation_items', ['id' => $legacyLink->getKey()]);
    }
}
