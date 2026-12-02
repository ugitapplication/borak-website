<?php

namespace Tests\Feature\Access;

use App\Filament\Resources\Amenities\Pages\ListAmenities;
use App\Models\Amenity;
use App\Models\NavigationItem;
use App\Models\Office;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Support\Access\UserAccess;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_deleting_an_amenity_soft_deletes_it_and_restore_brings_it_back(): void
    {
        $amenity = Amenity::factory()->create();

        $amenity->delete();

        $this->assertSoftDeleted('amenities', ['id' => $amenity->getKey()]);
        $this->assertNull(Amenity::query()->find($amenity->getKey()));
        $this->assertNotNull(Amenity::withTrashed()->find($amenity->getKey()));

        $amenity->restore();

        $this->assertNotSoftDeleted('amenities', ['id' => $amenity->getKey()]);
        $this->assertNotNull(Amenity::query()->find($amenity->getKey()));
    }

    public function test_deleting_an_office_soft_deletes_it_and_restore_brings_it_back(): void
    {
        $office = Office::factory()->create();

        $office->delete();

        $this->assertSoftDeleted('offices', ['id' => $office->getKey()]);
        $this->assertNull(Office::query()->find($office->getKey()));

        $office->restore();

        $this->assertNotSoftDeleted('offices', ['id' => $office->getKey()]);
    }

    public function test_deleting_a_navigation_item_soft_deletes_it_and_restore_brings_it_back(): void
    {
        $item = NavigationItem::factory()->create();

        $item->delete();

        $this->assertSoftDeleted('navigation_items', ['id' => $item->getKey()]);
        $this->assertNull(NavigationItem::query()->find($item->getKey()));

        $item->restore();

        $this->assertNotSoftDeleted('navigation_items', ['id' => $item->getKey()]);
    }

    public function test_deleting_a_user_soft_deletes_it_and_restore_brings_it_back(): void
    {
        $user = User::factory()->create();

        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $user->getKey()]);
        $this->assertNull(User::query()->find($user->getKey()));

        $user->restore();

        $this->assertNotSoftDeleted('users', ['id' => $user->getKey()]);
    }

    public function test_an_amenity_can_be_restored_from_the_list(): void
    {
        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        $amenity = Amenity::factory()->create();
        $amenity->delete();

        Livewire::test(ListAmenities::class)
            ->filterTable('trashed', false)
            ->callTableAction('restore', $amenity)
            ->assertNotified();

        $this->assertNotSoftDeleted('amenities', ['id' => $amenity->getKey()]);
    }

    public function test_force_delete_keeps_the_user_delete_guards(): void
    {
        // forceDelete mirrors delete: never yourself, never the last
        // super admin. Restore follows update semantics instead.
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $policy = new UserPolicy;

        $this->assertFalse($policy->forceDelete($admin, $admin));
        $this->assertTrue(UserAccess::isLastSuperAdmin($admin));

        $other = User::factory()->create();
        $other->delete();

        $this->assertTrue($policy->restore($admin, $other));
        $this->assertTrue($policy->forceDelete($admin, $other));
    }
}
