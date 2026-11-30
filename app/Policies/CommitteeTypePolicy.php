<?php

namespace App\Policies;

use App\Models\CommitteeType;
use App\Models\User;
use App\Support\Permissions;

class CommitteeTypePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::COMMITTEE_TYPES_VIEW);
    }

    public function view(User $actor, CommitteeType $type): bool
    {
        return $actor->can(Permissions::COMMITTEE_TYPES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::COMMITTEE_TYPES_CREATE);
    }

    public function update(User $actor, CommitteeType $type): bool
    {
        return $actor->can(Permissions::COMMITTEE_TYPES_UPDATE);
    }

    public function delete(User $actor, CommitteeType $type): bool
    {
        // Referenced-type blocking is enforced by the delete action
        // itself (see HandlesTypeDeletion) so the user receives an
        // actionable message. The permission below is still required.
        return $actor->can(Permissions::COMMITTEE_TYPES_DELETE);
    }

    public function restore(User $actor, CommitteeType $type): bool
    {
        // Restoring a type keeps every existing committee reference intact.
        return $this->update($actor, $type);
    }
}
