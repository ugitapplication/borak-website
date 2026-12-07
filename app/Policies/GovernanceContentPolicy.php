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
        // Anyone holding the update permission may edit a live record:
        // saving never publishes — edits on a live record are held as
        // pending (Changed) until someone with the publish permission
        // publishes them. The publish gate lives at publish time only.
        return $actor->can(Permissions::GOVERNANCE_CONTENTS_UPDATE);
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
}
