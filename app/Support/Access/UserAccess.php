<?php

namespace App\Support\Access;

use App\Models\User;
use App\Support\Roles;
use Spatie\Permission\Models\Role;

final class UserAccess
{
    public static function isLastSuperAdmin(User $user): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN)
            && User::query()->role(Roles::SUPER_ADMIN)->count() <= 1;
    }

    public static function canManageUser(User $actor, User $target): bool
    {
        return ! $target->hasRole(Roles::SUPER_ADMIN)
            || $actor->hasRole(Roles::SUPER_ADMIN);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public static function canAssignRoles(User $actor, ?User $target, array $roleNames): bool
    {
        $roleNames = array_values(array_unique($roleNames));

        $existingRoleNames = Role::query()
            ->whereIn('name', $roleNames)
            ->pluck('name')
            ->all();

        if (count($existingRoleNames) !== count($roleNames)) {
            return false;
        }

        $isSuperAdmin = $actor->hasRole(Roles::SUPER_ADMIN);

        if (! $isSuperAdmin) {
            if (in_array(Roles::SUPER_ADMIN, $roleNames, true)) {
                return false;
            }

            if ($target?->is($actor)) {
                return self::hasSameRoles($target, $roleNames);
            }

            if ($target && $target->hasRole(Roles::SUPER_ADMIN)) {
                return false;
            }
        }

        if (
            $target
            && self::isLastSuperAdmin($target)
            && ! in_array(Roles::SUPER_ADMIN, $roleNames, true)
        ) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private static function hasSameRoles(User $user, array $roleNames): bool
    {
        $current = $user->roles->pluck('name')->sort()->values()->all();
        $requested = collect($roleNames)->sort()->values()->all();

        return $current === $requested;
    }
}
