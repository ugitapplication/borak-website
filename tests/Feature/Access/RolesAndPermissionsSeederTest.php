<?php

namespace Tests\Feature\Access;

use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_is_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $roleCount = Role::query()->count();
        $permissionCount = Permission::query()->count();
        $superAdminPermissionCount = Role::findByName(Roles::SUPER_ADMIN)->permissions()->count();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame($roleCount, Role::query()->count());
        $this->assertSame($permissionCount, Permission::query()->count());
        $this->assertSame(
            $superAdminPermissionCount,
            Role::findByName(Roles::SUPER_ADMIN)->permissions()->count(),
        );
        $this->assertSame(count(Permissions::names()), $permissionCount);
        $this->assertSame(count(Roles::systemNames()), $roleCount);
    }

    public function test_popup_notice_permissions_are_seeded_and_granted_to_administrator(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $popupPermissions = [
            Permissions::POPUP_NOTICES_VIEW,
            Permissions::POPUP_NOTICES_CREATE,
            Permissions::POPUP_NOTICES_UPDATE,
            Permissions::POPUP_NOTICES_DELETE,
            Permissions::POPUP_NOTICES_PUBLISH,
            Permissions::POPUP_NOTICES_APPROVE,
        ];

        foreach ($popupPermissions as $permission) {
            $this->assertTrue(
                Permission::query()->where('name', $permission)->exists(),
                "The seeder did not create the {$permission} permission.",
            );
        }

        $administrator = Role::findByName(Roles::ADMINISTRATOR);

        foreach ($popupPermissions as $permission) {
            $this->assertTrue(
                $administrator->hasPermissionTo($permission),
                "The administrator role was not granted {$permission}.",
            );
        }
    }
}
