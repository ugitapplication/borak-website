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
}
