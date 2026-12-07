<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;
use App\Support\Permissions;

class JobPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::JOBS_VIEW);
    }

    public function view(User $actor, Job $job): bool
    {
        return $actor->can(Permissions::JOBS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::JOBS_CREATE);
    }

    public function update(User $actor, Job $job): bool
    {
        return $actor->can(Permissions::JOBS_UPDATE);
    }

    public function delete(User $actor, Job $job): bool
    {
        return $actor->can(Permissions::JOBS_DELETE);
    }

    public function restore(User $actor, Job $job): bool
    {
        // Restoring keeps the record as it was, so it follows update
        // semantics rather than delete ones.
        return $this->update($actor, $job);
    }

    public function forceDelete(User $actor, Job $job): bool
    {
        return $this->delete($actor, $job);
    }

    /**
     * Two-tier publish (D1): an actor holding jobs.publish
     * publishes a job directly. Without it, HR can create and edit
     * a job but the job stays unpublished.
     */
    public function publish(User $actor, Job $job): bool
    {
        return $actor->can(Permissions::JOBS_PUBLISH);
    }
}
