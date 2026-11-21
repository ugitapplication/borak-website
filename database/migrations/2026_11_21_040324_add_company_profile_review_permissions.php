<?php

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Company profiles become a mandatory maker-checker record, so the
     * submit/approve/request-changes capabilities are separate permissions
     * instead of being implied by update or publish.
     *
     * @var array<int, string>
     */
    private array $newPermissions = [
        Permissions::COMPANY_PROFILE_SUBMIT_REVIEW,
        Permissions::COMPANY_PROFILE_APPROVE,
        Permissions::COMPANY_PROFILE_REJECT_REVIEW,
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->newPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        // Grant the new permissions to existing system roles, matching the
        // defaults the seeder applies on a fresh installation.
        foreach (Roles::defaultPermissions() as $roleName => $permissionNames) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role === null) {
                continue;
            }

            $granted = array_values(array_intersect($this->newPermissions, $permissionNames));

            if ($granted !== []) {
                $role->givePermissionTo($granted);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->whereIn('name', $this->newPermissions)
            ->where('guard_name', 'web')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
