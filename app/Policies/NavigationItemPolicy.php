<?php

namespace App\Policies;

use App\Models\NavigationItem;
use App\Models\User;
use App\Support\Permissions;

class NavigationItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::NAVIGATION_VIEW);
    }

    public function view(User $actor, NavigationItem $item): bool
    {
        return $actor->can(Permissions::NAVIGATION_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::NAVIGATION_CREATE);
    }

    public function update(User $actor, NavigationItem $item): bool
    {
        return $actor->can(Permissions::NAVIGATION_UPDATE);
    }

    public function delete(User $actor, NavigationItem $item): bool
    {
        return $actor->can(Permissions::NAVIGATION_DELETE);
    }

    public function restore(User $actor, NavigationItem $item): bool
    {
        // Restoring keeps the record as it was, so it follows update
        // semantics rather than delete ones.
        return $this->update($actor, $item);
    }

    public function forceDelete(User $actor, NavigationItem $item): bool
    {
        return $this->delete($actor, $item);
    }
}
