<?php

namespace App\Policies;

use App\Models\GovernanceContent;
use App\Models\User;
use App\Support\Permissions;

class GovernanceContentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_VIEW);
    }

    public function view(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_CREATE);
    }

    public function update(User $actor, GovernanceContent $content): bool
    {
        if (! $actor->can(Permissions::GOVERNANCE_CONTENTS_UPDATE)) {
            return false;
        }

        // Without the publish capability, an editor may only change drafts.
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH) || $content->isDraft();
    }

    public function delete(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_DELETE);
    }

    public function restore(User $actor, GovernanceContent $content): bool
    {
        return $this->update($actor, $content);
    }

    public function publish(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH)
            && ($content->isDraft() || $content->isScheduled() || $content->isChanged());
    }

    public function schedule(User $actor, GovernanceContent $content): bool
    {
        return $this->publish($actor, $content);
    }

    public function cancelSchedule(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH)
            && $content->isScheduled();
    }

    public function unpublish(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH)
            && $content->isPublished();
    }

    public function submitReview(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_UPDATE);
    }

    public function approveReview(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_APPROVE);
    }

    public function requestChanges(User $actor, GovernanceContent $content): bool
    {
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_REJECT_REVIEW);
    }
}
