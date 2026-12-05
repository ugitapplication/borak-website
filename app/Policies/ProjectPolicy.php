<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;

class ProjectPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::PROJECTS_VIEW);
    }

    public function view(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::PROJECTS_CREATE);
    }

    public function update(User $actor, Project $project): bool
    {
        if (! $actor->can(Permissions::PROJECTS_UPDATE)) {
            return false;
        }

        // Without the publish capability, an editor may only change drafts.
        // Editing a live project would otherwise publish unreviewed changes.
        return $actor->can(Permissions::PROJECTS_PUBLISH) || $project->isDraft();
    }

    public function delete(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_DELETE);
    }

    public function restore(User $actor, Project $project): bool
    {
        // Restoring keeps the record (including its publication state) as it
        // was, so it follows update semantics rather than delete ones.
        return $this->update($actor, $project);
    }

    public function publish(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_PUBLISH)
            && ($project->isDraft() || $project->isScheduled() || $project->isChanged());
    }

    public function schedule(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_PUBLISH)
            && ($project->isDraft() || $project->isScheduled() || $project->isChanged());
    }

    public function cancelSchedule(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_PUBLISH)
            && $project->isScheduled();
    }

    public function unpublish(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_PUBLISH)
            && $project->isPublished();
    }

    public function submitReview(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_UPDATE);
    }

    public function approveReview(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_APPROVE);
    }

    public function requestChanges(User $actor, Project $project): bool
    {
        return $actor->can(Permissions::PROJECTS_REJECT_REVIEW);
    }
}
