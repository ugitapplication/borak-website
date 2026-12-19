<?php

namespace Tests\Feature\Settings;

use App\Enums\OfficeType;
use App\Models\Media;
use App\Models\Office;
use App\Models\SiteSetting;
use App\Support\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PublicSettingsIntegrationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_service_returns_configured_values(): void
    {
        SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'tagline' => 'Building tomorrow.',
            'company_description' => 'A considered developer.',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
            'general_contact' => 'Email us any time.',
            'additional_phones' => ['+8801800000000'],
            'additional_emails' => ['sales@acme.test'],
            'facebook_url' => 'https://facebook.com/acme',
            'linkedin_url' => 'https://linkedin.com/company/acme',
            'seo_default_title' => 'Acme — Homes',
            'seo_default_description' => 'Acme builds considered homes.',
        ]);

        $service = app(SettingsService::class);

        $this->assertSame('Acme Estates', $service->companyName());
        $this->assertSame('Building tomorrow.', $service->tagline());
        $this->assertSame('A considered developer.', $service->companyDescription());
        $this->assertSame('+8801700000000', $service->primaryPhone());
        $this->assertSame(['+8801800000000'], $service->additionalPhones());
        $this->assertSame('info@acme.test', $service->primaryEmail());
        $this->assertSame(['sales@acme.test'], $service->additionalEmails());
        $this->assertSame('12 Main Road, Dhaka', $service->registeredAddress());
        $this->assertSame('Email us any time.', $service->generalContact());
        $this->assertSame('Acme — Homes', $service->seoTitle());
        $this->assertSame('Acme builds considered homes.', $service->seoDescription());
        $this->assertSame([
            ['label' => 'Facebook', 'url' => 'https://facebook.com/acme'],
            ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/company/acme'],
        ], $service->socialLinks());
        $this->assertSame([
            'phone' => '+8801700000000',
            'whatsapp' => null,
            'email' => 'info@acme.test',
            'address' => '12 Main Road, Dhaka',
        ], $service->contact());
    }

    public function test_empty_settings_fall_back_to_site_config(): void
    {
        SiteSetting::factory()->empty()->create();

        $service = app(SettingsService::class);

        $this->assertSame(config('site.name'), $service->companyName());
        $this->assertSame(config('site.tagline'), $service->tagline());
        $this->assertSame(config('site.seo.title'), $service->seoTitle());
        $this->assertNull($service->seoDescription());
        $this->assertSame([], $service->socialLinks());
        $this->assertSame([], $service->offices());
    }

    public function test_footer_renders_contact_and_social_from_settings(): void
    {
        SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'tagline' => 'Building tomorrow.',
            'primary_phone' => '+880 1700 000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
            'facebook_url' => 'https://facebook.com/acme',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Acme Estates')
            ->assertSee('Building tomorrow.')
            ->assertSee('+880 1700 000000')
            ->assertSee('info@acme.test')
            ->assertSee('12 Main Road, Dhaka')
            ->assertSee('https://facebook.com/acme', false);
    }

    public function test_footer_still_works_when_settings_are_empty(): void
    {
        SiteSetting::factory()->empty()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee(config('site.name'))
            ->assertSee('All rights reserved');
    }

    public function test_contact_page_renders_contact_details_and_active_offices(): void
    {
        $settings = SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'tagline' => 'Building tomorrow.',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
            'facebook_url' => 'https://facebook.com/acme',
        ]);

        Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Head Office',
            'type' => OfficeType::Registered->value,
            'address' => '12 Main Road, Dhaka',
            'email' => 'head@acme.test',
            'business_hours' => 'Sun–Thu, 9:00–18:00',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'is_primary' => true,
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Head Office')
            ->assertSee('12 Main Road, Dhaka')
            ->assertSee('head@acme.test')
            ->assertSee('Sun–Thu, 9:00–18:00')
            ->assertSee('Primary office')
            ->assertSee('google.com/maps?q=23.8103,90.4125', false)
            ->assertSee('destination=23.8103,90.4125', false);
    }

    public function test_contact_page_hides_inactive_offices(): void
    {
        $settings = SiteSetting::factory()->create();

        Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Active Office',
        ]);

        Office::factory()->inactive()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Closed Office',
        ]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Active Office')
            ->assertDontSee('Closed Office');
    }

    public function test_private_logo_media_is_never_exposed_publicly(): void
    {
        $private = Media::factory()->create(['visibility' => Media::VISIBILITY_PRIVATE]);

        SiteSetting::factory()->create(['logo_media_id' => $private->getKey()]);

        $this->assertNull(app(SettingsService::class)->logoUrl());
        $this->assertNull(app(SettingsService::class)->faviconUrl());
    }

    public function test_trashed_logo_media_is_not_exposed(): void
    {
        $trashed = Media::factory()->public()->trashed()->create();

        SiteSetting::factory()->create(['logo_media_id' => $trashed->getKey()]);

        $this->assertNull(app(SettingsService::class)->logoUrl());
    }

    public function test_public_logo_media_resolves_to_a_url(): void
    {
        $logo = Media::factory()->public()->create();

        SiteSetting::factory()->create(['logo_media_id' => $logo->getKey()]);

        $url = app(SettingsService::class)->logoUrl();

        $this->assertNotNull($url);
        $this->assertStringContainsString($logo->uuid, $url);
    }

    public function test_public_light_logo_media_resolves_to_a_url(): void
    {
        $logo = Media::factory()->public()->create();

        SiteSetting::factory()->create(['logo_light_media_id' => $logo->getKey()]);

        $url = app(SettingsService::class)->logoLightUrl();

        $this->assertNotNull($url);
        $this->assertStringContainsString($logo->uuid, $url);
    }

    public function test_private_light_logo_media_is_never_exposed_publicly(): void
    {
        $private = Media::factory()->create(['visibility' => Media::VISIBILITY_PRIVATE]);

        SiteSetting::factory()->create(['logo_light_media_id' => $private->getKey()]);

        $this->assertNull(app(SettingsService::class)->logoLightUrl());
    }

    public function test_a_snapshot_cached_before_the_light_logo_existed_still_resolves(): void
    {
        $service = app(SettingsService::class);
        $stale = Arr::except($service->snapshot(), 'logo_light_media_id');

        Cache::put(SettingsService::CACHE_KEY, $stale);

        $this->assertNull($service->logoLightUrl());
        $this->assertArrayHasKey('logo_light_media_id', $service->snapshot());
    }

    public function test_office_changes_invalidate_the_public_cache(): void
    {
        $settings = SiteSetting::factory()->create();
        $service = app(SettingsService::class);

        $this->assertSame([], $service->offices());

        $office = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Head Office',
        ]);

        $this->assertSame('Head Office', $service->offices()[0]['name']);

        $office->update(['is_active' => false]);

        $this->assertSame([], $service->offices());
    }

    public function test_layout_emits_default_organization_structured_data(): void
    {
        SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'facebook_url' => 'https://facebook.com/acme',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"telephone":"+8801700000000"', false)
            ->assertSee('https://facebook.com/acme', false);
    }

    public function test_header_and_footer_render_the_stored_logo(): void
    {
        $logo = Media::factory()->public()->create();

        SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'logo_media_id' => $logo->getKey(),
        ]);

        $response = $this->get('/')
            ->assertOk()
            ->assertSee($logo->uuid)
            ->assertDontSee('>Acme Estates</span>', false);

        // The footer logo links home, like the header brand mark. The
        // header link carries a class, so this exact string is the footer.
        $response->assertSee('<a href="'.rtrim((string) config('app.url'), '/').'" aria-label="Acme Estates — home">', false);
    }
}
