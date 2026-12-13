<?php

namespace App\Policies;

use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Permissions;

class PopupNoticePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_VIEW);
    }

    public function view(User $actor, PopupNotice $notice): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_CREATE);
    }

    public function update(User $actor, PopupNotice $notice): bool
    {
        // Anyone holding the update permission may edit a live record:
        // saving never publishes — edits on a live record are held as
        // pending (Changed) until someone with the publish permission
        // publishes them. The publish gate lives at publish time only.
        return $actor->can(Permissions::POPUP_NOTICES_UPDATE);
    }

    public function delete(User $actor, PopupNotice $notice): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_DELETE);
    }

    public function restore(User $actor, PopupNotice $notice): bool
    {
        return $this->update($actor, $notice);
    }

    public function publish(User $actor, PopupNotice $notice): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_PUBLISH)
            && ($notice->isDraft() || $notice->isScheduled() || $notice->isChanged());
    }

    public function schedule(User $actor, PopupNotice $notice): bool
    {
        return $this->publish($actor, $notice);
    }

    public function cancelSchedule(User $actor, PopupNotice $notice): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_PUBLISH)
            && $notice->isScheduled();
    }

    public function unpublish(User $actor, PopupNotice $notice): bool
    {
        return $actor->can(Permissions::POPUP_NOTICES_PUBLISH)
            && $notice->isPublished();
    }
}
