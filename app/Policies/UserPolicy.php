<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Access\UserAccess;
use App\Support\Permissions;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::USERS_VIEW);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_VIEW)
            && UserAccess::canManageUser($actor, $target);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::USERS_CREATE);
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_UPDATE)
            && UserAccess::canManageUser($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_DELETE)
            && ! $target->is($actor)
            && UserAccess::canManageUser($actor, $target)
            && ! UserAccess::isLastSuperAdmin($target);
    }

    public function activate(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_ACTIVATE)
            && UserAccess::canManageUser($actor, $target);
    }

    public function deactivate(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_DEACTIVATE)
            && ! $target->is($actor)
            && UserAccess::canManageUser($actor, $target)
            && ! UserAccess::isLastSuperAdmin($target);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function syncRoles(User $actor, User $target, array $roleNames): bool
    {
        return $actor->can(Permissions::USERS_UPDATE)
            && UserAccess::canAssignRoles($actor, $target, $roleNames);
    }
}
