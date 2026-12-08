<?php

namespace App\Policies;

use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;

class PersonPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::PEOPLE_VIEW);
    }

    public function view(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::PEOPLE_CREATE);
    }

    public function update(User $actor, Person $person): bool
    {
        // Anyone holding the update permission may edit a live record:
        // saving never publishes — edits on a live record are held as
        // pending (Changed) until someone with the publish permission
        // publishes them. The publish gate lives at publish time only.
        return $actor->can(Permissions::PEOPLE_UPDATE);
    }

    public function delete(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_DELETE);
    }

    public function restore(User $actor, Person $person): bool
    {
        return $this->update($actor, $person);
    }

    public function publish(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_PUBLISH)
            && ($person->isDraft() || $person->isScheduled() || $person->isChanged());
    }

    public function schedule(User $actor, Person $person): bool
    {
        return $this->publish($actor, $person);
    }

    public function cancelSchedule(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_PUBLISH)
            && $person->isScheduled();
    }

    public function unpublish(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_PUBLISH)
            && $person->isPublished();
    }

    public function submitReview(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_SUBMIT_REVIEW);
    }

    public function approveReview(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_APPROVE);
    }

    public function requestChanges(User $actor, Person $person): bool
    {
        return $actor->can(Permissions::PEOPLE_REJECT_REVIEW);
    }
}
