<?php

namespace Tests\Feature\Company;

use App\Models\CompanyProfile;
use App\Models\Page;
use App\Models\Person;
use Database\Seeders\RedirectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The company profile's public home is the About page (`/about-us`):
 * `/company` permanently redirects there, the legacy company addresses
 * follow, and the sitemaps advertise the About page and the leadership
 * page — never the retired `/company` address. The CompanyProfile
 * record itself still exists for the admin and the history timeline;
 * it no longer renders a public page of its own.
 */
class PublicCompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_address_redirects_permanently_to_the_about_page(): void
    {
        // The route redirect answers with the relative path.
        $this->get('/company')
            ->assertStatus(301)
            ->assertHeader('Location', '/about-us');

        // A published profile does not bring the old page back.
        CompanyProfile::factory()->published()->create();

        $this->get('/company')
            ->assertStatus(301)
            ->assertHeader('Location', '/about-us');
    }

    public function test_legacy_company_addresses_redirect_to_the_about_page(): void
    {
        $this->seed(RedirectSeeder::class);

        $this->get('/company-profile')
            ->assertStatus(301)
            ->assertHeader('Location', url('/about-us'));

        $this->get('/company/message-chairperson')
            ->assertStatus(301)
            ->assertHeader('Location', url('/about-us').'#message-chairperson');

        $this->get('/company/message-md')
            ->assertStatus(301)
            ->assertHeader('Location', url('/about-us').'#message-md');
    }

    public function test_about_us_is_not_shadowed_by_a_redirect(): void
    {
        $this->seed(RedirectSeeder::class);

        $this->assertDatabaseMissing('redirects', ['source_path' => '/about-us']);

        Page::factory()->published()->create(['slug' => 'about-us']);

        $this->get('/about-us')->assertOk();
    }

    public function test_sitemap_lists_about_and_leadership_but_never_the_retired_company_address(): void
    {
        $this->get('/sitemap-pages.xml')
            ->assertOk()
            ->assertDontSee('<loc>'.url('/about-us').'</loc>', false)
            ->assertDontSee('<loc>'.url('/company/leadership').'</loc>', false);

        Page::factory()->published()->create(['slug' => 'about-us']);
        Person::factory()->published()->create();

        $this->get('/sitemap-pages.xml')
            ->assertOk()
            ->assertSee('<loc>'.url('/about-us').'</loc>', false)
            ->assertSee('<loc>'.url('/company/leadership').'</loc>', false)
            ->assertDontSee('<loc>'.url('/company').'</loc>', false);
    }

    public function test_sitemap_omits_cms_pages_retired_by_active_redirects(): void
    {
        Page::factory()->published()->create(['slug' => 'company-profile']);
        Page::factory()->published()->create(['slug' => 'retained-cms-page']);

        $this->seed(RedirectSeeder::class);

        $this->get('/sitemap-pages.xml')
            ->assertOk()
            ->assertDontSee('<loc>'.url('/company-profile').'</loc>', false)
            ->assertSee('<loc>'.url('/retained-cms-page').'</loc>', false);
    }
}
