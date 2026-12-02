<?php

namespace Tests\Feature\Settings;

use App\Enums\OfficeType;
use App\Filament\Resources\Offices\Pages\CreateOffice;
use App\Filament\Resources\Offices\Pages\EditOffice;
use App\Filament\Resources\Offices\Pages\ListOffices;
use App\Models\Office;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class OfficeManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_create_an_office(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreateOffice::class)
            ->fillForm([
                'name' => 'Head Office',
                'type' => OfficeType::Registered->value,
                'address' => '12 Main Road, Dhaka',
                'phone' => '+880 1700 000000',
                'email' => 'head@acme.test',
                'business_hours' => 'Sun–Thu, 9:00–18:00',
                'latitude' => 23.8103,
                'longitude' => 90.4125,
                'is_primary' => true,
                'is_active' => true,
                'display_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('offices', [
            'name' => 'Head Office',
            'type' => OfficeType::Registered->value,
            'is_primary' => true,
        ]);

        // The settings singleton is created on demand so offices always have
        // an owner, even before the settings page has been saved.
        $this->assertDatabaseCount('site_settings', 1);
    }

    public function test_administrator_can_update_an_office(): void
    {
        $settings = SiteSetting::factory()->create();
        $office = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Old Office',
        ]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(EditOffice::class, ['record' => $office->getRouteKey()])
            ->fillForm(['name' => 'Renamed Office'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Renamed Office', $office->fresh()->name);
    }

    public function test_office_name_is_required(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreateOffice::class)
            ->fillForm([
                'name' => '',
                'type' => OfficeType::Branch->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['name']);

        $this->assertDatabaseCount('offices', 0);
    }

    public function test_office_email_and_coordinates_are_validated(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreateOffice::class)
            ->fillForm([
                'name' => 'Broken Office',
                'email' => 'not-an-email',
                'latitude' => 200,
                'longitude' => -500,
            ])
            ->call('create')
            ->assertHasFormErrors(['email', 'latitude', 'longitude']);

        $this->assertDatabaseCount('offices', 0);
    }

    public function test_only_one_office_can_be_primary(): void
    {
        $settings = SiteSetting::factory()->create();

        $first = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'is_primary' => true,
        ]);

        $second = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'is_primary' => true,
        ]);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, Office::query()->where('is_primary', true)->count());
    }

    public function test_mark_primary_action_promotes_an_office(): void
    {
        $settings = SiteSetting::factory()->create();

        $first = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'is_primary' => true,
        ]);

        $second = Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
        ]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(ListOffices::class)
            ->callTableAction('markPrimary', $second);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_office_can_be_deleted(): void
    {
        $settings = SiteSetting::factory()->create();
        $office = Office::factory()->create(['site_setting_id' => $settings->getKey()]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(ListOffices::class)
            ->callTableAction('delete', $office);

        // Deleting soft-deletes: the row stays (restorable from the
        // list) but disappears from every normal query.
        $this->assertSoftDeleted('offices', ['id' => $office->getKey()]);
        $this->assertNull(Office::query()->find($office->getKey()));
    }

    public function test_user_without_permission_cannot_access_offices(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/offices')->assertForbidden();
        $this->get('/admin/offices/create')->assertForbidden();
    }

    public function test_viewer_can_view_offices_but_not_create_them(): void
    {
        $this->actingAs($this->userWithRole(Roles::VIEWER));

        $this->get('/admin/offices')->assertOk();
        $this->get('/admin/offices/create')->assertForbidden();
    }
}
