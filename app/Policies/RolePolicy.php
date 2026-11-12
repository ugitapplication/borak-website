<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::ROLES_VIEW);
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->can(Permissions::ROLES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::ROLES_CREATE);
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->can(Permissions::ROLES_UPDATE)
            && $role->name !== Roles::SUPER_ADMIN;
    }

    public function delete(User $actor, Role $role): bool
    {
        return $actor->can(Permissions::ROLES_DELETE)
            && ! Roles::isSystem($role->name)
            && $role->users()->count() === 0;
    }

    public function syncPermissions(User $actor, Role $role): bool
    {
        return $actor->can(Permissions::ROLES_MANAGE)
            && $role->name !== Roles::SUPER_ADMIN;
    }
}
