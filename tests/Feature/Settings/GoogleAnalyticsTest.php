<?php

namespace Tests\Feature\Settings;

use App\Filament\Pages\ManageSettings;
use App\Models\SiteSetting;
use App\Support\Roles;
use App\Support\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class GoogleAnalyticsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_tag_loader_renders_with_configured_id_on_public_pages(): void
    {
        SiteSetting::factory()->create(['google_analytics_measurement_id' => 'G-TEST123456']);

        $this->assertSame('G-TEST123456', app(SettingsService::class)->googleAnalyticsMeasurementId());

        $response = $this->get('/contact');

        $response->assertOk();
        $response->assertSee('G-TEST123456', false);
        $response->assertSee('googletagmanager.com/gtag/js', false);
        $response->assertSee('__borakLoadAnalytics', false);
        $response->assertSee('borak-cookie-consent', false);
    }

    public function test_nothing_renders_when_no_id_is_configured(): void
    {
        SiteSetting::factory()->create();

        $this->assertNull(app(SettingsService::class)->googleAnalyticsMeasurementId());

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('googletagmanager', false)
            ->assertDontSee('__borakLoadAnalytics', false)
            ->assertDontSee('__borakAnalyticsId', false);
    }

    public function test_tag_is_not_rendered_on_admin_pages(): void
    {
        SiteSetting::factory()->create(['google_analytics_measurement_id' => 'G-TEST123456']);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('googletagmanager', false)
            ->assertDontSee('__borakLoadAnalytics', false);
    }

    public function test_admin_can_save_measurement_id_in_settings(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['google_analytics_measurement_id' => 'G-TEST123456'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('G-TEST123456', SiteSetting::query()->firstOrFail()->google_analytics_measurement_id);
        $this->assertSame('G-TEST123456', app(SettingsService::class)->googleAnalyticsMeasurementId());
    }
}
