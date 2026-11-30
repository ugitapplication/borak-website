<?php

namespace App\Policies;

use App\Models\LeadershipGroup;
use App\Models\User;
use App\Support\Permissions;

class LeadershipGroupPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::LEADERSHIP_GROUPS_VIEW);
    }

    public function view(User $actor, LeadershipGroup $group): bool
    {
        return $actor->can(Permissions::LEADERSHIP_GROUPS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::LEADERSHIP_GROUPS_CREATE);
    }

    public function update(User $actor, LeadershipGroup $group): bool
    {
        return $actor->can(Permissions::LEADERSHIP_GROUPS_UPDATE);
    }

    public function delete(User $actor, LeadershipGroup $group): bool
    {
        // Referenced-group blocking is enforced by the delete action
        // itself (see HandlesGroupDeletion) so the user receives an
        // actionable message. The permission below is still required.
        return $actor->can(Permissions::LEADERSHIP_GROUPS_DELETE);
    }

    public function restore(User $actor, LeadershipGroup $group): bool
    {
        // Restoring a group keeps every existing person reference intact.
        return $this->update($actor, $group);
    }
}
