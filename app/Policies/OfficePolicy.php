<?php

namespace App\Policies;

use App\Models\Office;
use App\Models\User;
use App\Support\Permissions;

class OfficePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::OFFICES_VIEW);
    }

    public function view(User $actor, Office $office): bool
    {
        return $actor->can(Permissions::OFFICES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::OFFICES_CREATE);
    }

    public function update(User $actor, Office $office): bool
    {
        return $actor->can(Permissions::OFFICES_UPDATE);
    }

    public function delete(User $actor, Office $office): bool
    {
        return $actor->can(Permissions::OFFICES_DELETE);
    }

    public function restore(User $actor, Office $office): bool
    {
        // Restoring keeps the record as it was, so it follows update
        // semantics rather than delete ones.
        return $this->update($actor, $office);
    }

    public function forceDelete(User $actor, Office $office): bool
    {
        return $this->delete($actor, $office);
    }
}
