<?php

namespace Tests\Feature\Settings;

use App\Filament\Pages\ManageSettings;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Roles;
use App\Support\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class GlobalSettingsManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_settings_and_offices_appear_in_the_admin_navigation(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Site settings')
            ->assertSee('/admin/settings', false)
            ->assertSee('Offices')
            ->assertSee('/admin/offices', false);
    }

    public function test_navigation_hides_settings_and_offices_without_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('/admin/settings', false)
            ->assertDontSee('/admin/offices', false);
    }

    public function test_administrator_can_create_the_settings_singleton(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'company_name' => 'Acme Estates',
                'tagline' => 'Building tomorrow.',
                'primary_phone' => '+880 1700 000000',
                'primary_email' => 'info@acme.test',
                'additional_phones' => ['+880 1800 000000'],
                'additional_emails' => ['sales@acme.test'],
                'registered_address' => '12 Main Road, Dhaka',
                'general_contact' => 'Reach us during business hours.',
                'facebook_url' => 'https://facebook.com/acme',
                'seo_default_title' => 'Acme Estates',
                'seo_default_description' => 'Acme builds considered homes.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::query()->firstOrFail();

        $this->assertDatabaseCount('site_settings', 1);
        $this->assertSame('Acme Estates', $settings->company_name);
        $this->assertSame(['+880 1800 000000'], $settings->additional_phones);
        $this->assertSame(['sales@acme.test'], $settings->additional_emails);
        $this->assertSame($admin->getKey(), $settings->created_by);
        $this->assertSame($admin->getKey(), $settings->updated_by);
    }

    public function test_administrator_can_update_existing_settings(): void
    {
        $settings = SiteSetting::factory()->create(['company_name' => 'Old Name']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['company_name' => 'New Name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('site_settings', 1);
        $this->assertSame('New Name', $settings->fresh()->company_name);
    }

    public function test_invalid_additional_email_is_rejected(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['additional_emails' => ['not-an-email']])
            ->call('save')
            ->assertHasFormErrors(['additional_emails.0']);

        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_user_without_permission_cannot_access_the_settings_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/settings')->assertForbidden();
    }

    public function test_viewer_can_view_but_not_save_settings(): void
    {
        $this->actingAs($this->userWithRole(Roles::VIEWER));

        $this->get('/admin/settings')->assertOk();

        Livewire::test(ManageSettings::class)
            ->fillForm(['company_name' => 'Escalated'])
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_public_logo_can_be_selected(): void
    {
        $logo = Media::factory()->public()->create();
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['company_name' => 'Acme', 'logo_media_id' => $logo->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($logo->getKey(), SiteSetting::query()->firstOrFail()->logo_media_id);
    }

    public function test_private_media_cannot_be_selected_as_logo(): void
    {
        $private = Media::factory()->create(['visibility' => Media::VISIBILITY_PRIVATE]);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['logo_media_id' => $private->getKey()])
            ->call('save')
            ->assertHasFormErrors(['logo_media_id']);

        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_administrator_can_set_a_dedicated_enquiry_email(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'primary_email' => 'info@acme.test',
                'enquiry_email' => 'enquiries@acme.test',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::query()->firstOrFail();

        $this->assertSame('info@acme.test', $settings->primary_email);
        $this->assertSame('enquiries@acme.test', $settings->enquiry_email);
        $this->assertSame('enquiries@acme.test', app(SettingsService::class)->enquiryRecipient());
    }

    public function test_settings_state_the_effective_recipient_when_falling_back_to_primary_email(): void
    {
        SiteSetting::factory()->create([
            'primary_email' => 'sales@example.test',
            'enquiry_email' => null,
        ]);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->assertOk()
            ->assertSee('Leave empty to keep sending enquiries to the Primary email (sales@example.test).')
            ->assertDontSee('No enquiry email is configured');
    }

    public function test_settings_state_the_dedicated_enquiry_address_when_set(): void
    {
        SiteSetting::factory()->create([
            'primary_email' => 'info@example.test',
            'enquiry_email' => 'enquiries@example.test',
        ]);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->assertOk()
            ->assertSee('Website enquiries are emailed to enquiries@example.test.')
            ->assertDontSee('No enquiry email is configured');
    }

    public function test_settings_warn_when_no_enquiry_email_is_configured(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->assertOk()
            ->assertSee('No enquiry email is configured');
    }

    public function test_saving_settings_invalidates_the_public_cache(): void
    {
        $settings = SiteSetting::factory()->create(['company_name' => 'Original']);
        $service = app(SettingsService::class);

        $this->assertSame('Original', $service->companyName());

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['company_name' => 'Updated'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated', $service->companyName());
        $this->assertSame('Updated', $settings->fresh()->company_name);
    }
}
