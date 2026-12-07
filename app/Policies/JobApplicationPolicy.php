<?php

namespace App\Policies;

use App\Models\JobApplication;
use App\Models\User;
use App\Support\Permissions;

/**
 * Applications arrive from the public site — nobody creates one
 * from the admin. HR reads the inbox, marks rows reviewed, and
 * downloads CVs. Deleting removes a candidate record, so it is a
 * separate permission.
 */
class JobApplicationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::JOB_APPLICATIONS_VIEW);
    }

    public function view(User $actor, JobApplication $application): bool
    {
        return $actor->can(Permissions::JOB_APPLICATIONS_VIEW);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, JobApplication $application): bool
    {
        return $actor->can(Permissions::JOB_APPLICATIONS_UPDATE);
    }

    public function delete(User $actor, JobApplication $application): bool
    {
        return $actor->can(Permissions::JOB_APPLICATIONS_DELETE);
    }

    public function restore(User $actor, JobApplication $application): bool
    {
        return $this->update($actor, $application);
    }

    public function forceDelete(User $actor, JobApplication $application): bool
    {
        return $this->delete($actor, $application);
    }
}
