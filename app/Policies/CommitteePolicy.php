<?php

namespace App\Policies;

use App\Models\Committee;
use App\Models\User;
use App\Support\Permissions;

class CommitteePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::COMMITTEES_VIEW);
    }

    public function view(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::COMMITTEES_CREATE);
    }

    public function update(User $actor, Committee $committee): bool
    {
        // Anyone holding the update permission may edit a live committee:
        // saving never publishes — edits on a live record are held as
        // pending (Changed) until someone with the publish permission
        // publishes them. The publish gate lives at publish time only.
        return $actor->can(Permissions::COMMITTEES_UPDATE);
    }

    public function delete(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_DELETE);
    }

    public function restore(User $actor, Committee $committee): bool
    {
        return $this->update($actor, $committee);
    }

    public function publish(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_PUBLISH)
            && ($committee->isDraft() || $committee->isScheduled() || $committee->isChanged());
    }

    public function schedule(User $actor, Committee $committee): bool
    {
        return $this->publish($actor, $committee);
    }

    public function cancelSchedule(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_PUBLISH)
            && $committee->isScheduled();
    }

    public function unpublish(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_PUBLISH)
            && $committee->isPublished();
    }

    public function submitReview(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_UPDATE);
    }

    public function approveReview(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_APPROVE);
    }

    public function requestChanges(User $actor, Committee $committee): bool
    {
        return $actor->can(Permissions::COMMITTEES_REJECT_REVIEW);
    }
}
