<?php

namespace Tests\Feature\Company;

use App\Models\CompanyProfile;
use App\Models\Media;
use App\Models\Page;
use App\Models\Person;
use Database\Seeders\RedirectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    private function publishedProfile(array $overrides = []): CompanyProfile
    {
        return CompanyProfile::factory()->published()->create($overrides);
    }

    public function test_published_company_profile_renders_verified_facts_and_the_approved_ipo_status(): void
    {
        $this->publishedProfile([
            'heading' => 'Building for the long term',
            'intro' => 'A verified introduction to the company.',
            'about' => '<p>Verified corporate history.</p>',
            'founded_on' => '1991-08-18',
            'commercial_operations_year' => 1996,
            'public_company_since' => '2010-08-28',
            'head_office' => 'Unique Trade Centre, The Westin Dhaka',
            'meta_title' => 'Company profile | BORAK',
            'meta_description' => 'Verified company description.',
        ]);

        $response = $this->get('/company')->assertOk();

        $response->assertSee('<title>Company profile | BORAK</title>', false);
        $response->assertSee('<link rel="canonical" href="'.url('/company').'">', false);
        $response->assertSee('Building for the long term');
        $response->assertSee('A verified introduction to the company.');
        $response->assertSee('Verified corporate history.');
        $response->assertSee('18 August 1991');
        $response->assertSee('1996');
        $response->assertSee('28 August 2010');
        $response->assertSee('Unique Trade Centre, The Westin Dhaka');
        $response->assertSee('IPO application/preparation is in progress.');
        $response->assertSee('AboutPage', false);
        $response->assertDontSee('contact@borakbd.com');
        $response->assertDontSee('+8801234567891');

        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_draft_or_missing_company_profile_is_not_public(): void
    {
        CompanyProfile::factory()->draft()->create();

        $this->get('/company')->assertNotFound();

        CompanyProfile::query()->delete();

        $this->get('/company')->assertNotFound();
    }

    public function test_company_profile_sanitizes_rich_copy_and_hides_sections_without_verified_content(): void
    {
        $this->publishedProfile([
            'about' => '<p>Safe company history.</p><script>alert(1)</script><p><a href="javascript:alert(2)">Bad link</a></p>',
            'mission' => null,
            'vision' => null,
            'values' => [],
            'milestones' => [],
        ]);

        $response = $this->get('/company')->assertOk();

        $response->assertSee('Safe company history.');
        $response->assertDontSee('alert(1)');
        $response->assertDontSee('javascript:', false);
        $response->assertDontSee('Mission and vision');
        $response->assertDontSee('What guides our work');
        $response->assertDontSee('Milestones');
    }

    public function test_company_profile_respects_custom_canonical_and_social_preview_metadata(): void
    {
        $media = Media::factory()->public()->create([
            'title' => 'BORAK leadership team',
            'alt_text' => 'BORAK leadership team',
        ]);

        $this->publishedProfile([
            'canonical_url' => 'https://example.test/company-canonical',
            'og_image_media_id' => $media->getKey(),
        ]);

        $this->get('/company')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://example.test/company-canonical">', false)
            ->assertSee('<meta property="og:url" content="https://example.test/company-canonical">', false)
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('<meta property="og:image:alt" content="BORAK leadership team">', false);
    }

    public function test_legacy_company_addresses_redirect_to_the_company_profile(): void
    {
        $this->seed(RedirectSeeder::class);

        $this->get('/about-us')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company'));

        $this->get('/company-profile')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company'));
    }

    public function test_sitemap_lists_company_routes_only_when_their_content_is_published(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(url('/company'), false)
            ->assertDontSee(url('/company/leadership'), false);

        $this->publishedProfile();
        Person::factory()->published()->create();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url('/company'), false)
            ->assertSee(url('/company/leadership'), false);
    }

    public function test_sitemap_omits_cms_pages_retired_by_active_redirects(): void
    {
        $this->publishedProfile();

        Page::factory()->published()->create(['slug' => 'about-us']);
        Page::factory()->published()->create(['slug' => 'retained-cms-page']);

        $this->seed(RedirectSeeder::class);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(url('/about-us'), false)
            ->assertSee(url('/retained-cms-page'), false)
            ->assertSee(url('/company'), false);
    }
}
