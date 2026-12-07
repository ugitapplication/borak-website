<?php

namespace Database\Seeders;

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::names() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        // Permissions dropped from the definitions are dead: remove
        // their rows so they can never be assigned again (re-running the
        // seeder after a permission is deleted cleans it up).
        Permission::query()
            ->whereNotIn('name', Permissions::names())
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Roles::defaultPermissions() as $roleName => $permissionNames) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissionNames);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
