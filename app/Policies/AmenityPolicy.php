<?php

namespace App\Policies;

use App\Models\Amenity;
use App\Models\User;
use App\Support\Permissions;

class AmenityPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::AMENITIES_VIEW);
    }

    public function view(User $actor, Amenity $amenity): bool
    {
        return $actor->can(Permissions::AMENITIES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::AMENITIES_CREATE);
    }

    public function update(User $actor, Amenity $amenity): bool
    {
        return $actor->can(Permissions::AMENITIES_UPDATE);
    }

    public function delete(User $actor, Amenity $amenity): bool
    {
        // Referenced-amenity blocking is enforced by the delete action itself
        // (HandlesAmenityDeletion) plus the pivot's restrict constraint, so the
        // administrator gets an actionable message. The permission is still
        // required.
        return $actor->can(Permissions::AMENITIES_DELETE);
    }

    public function restore(User $actor, Amenity $amenity): bool
    {
        // Restoring keeps the record as it was, so it follows update
        // semantics rather than delete ones.
        return $this->update($actor, $amenity);
    }

    public function forceDelete(User $actor, Amenity $amenity): bool
    {
        return $this->delete($actor, $amenity);
    }
}
