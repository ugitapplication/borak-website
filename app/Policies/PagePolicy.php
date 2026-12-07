<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;
use App\Support\Permissions;

class PagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::PAGES_VIEW);
    }

    public function view(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::PAGES_CREATE);
    }

    public function update(User $actor, Page $page): bool
    {
        // Anyone holding the update permission may edit a live page:
        // saving never publishes — edits on a live record are held as
        // pending (Changed) until someone with the publish permission
        // publishes them. The publish gate lives at publish time only.
        return $actor->can(Permissions::PAGES_UPDATE);
    }

    public function delete(User $actor, Page $page): bool
    {
        // The homepage is the site root. Deleting it would leave `/` on the
        // fallback while the unique slug stayed occupied, so it is never
        // deletable regardless of role.
        if ($page->isHomepage()) {
            return false;
        }

        return $actor->can(Permissions::PAGES_DELETE);
    }

    public function forceDelete(User $actor, Page $page): bool
    {
        if ($page->isHomepage()) {
            return false;
        }

        return $actor->can(Permissions::PAGES_DELETE);
    }

    public function restore(User $actor, Page $page): bool
    {
        // Restoring keeps the record (including its publication state) as it
        // was, so it follows update semantics rather than delete ones.
        return $this->update($actor, $page);
    }

    public function publish(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_PUBLISH)
            && ($page->isDraft() || $page->isScheduled() || $page->isChanged());
    }

    public function schedule(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_PUBLISH)
            && ($page->isDraft() || $page->isScheduled() || $page->isChanged());
    }

    public function cancelSchedule(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_PUBLISH)
            && $page->isScheduled();
    }

    public function unpublish(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_PUBLISH)
            && $page->isPublished();
    }

    public function submitReview(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_UPDATE);
    }

    public function approveReview(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_APPROVE);
    }

    public function requestChanges(User $actor, Page $page): bool
    {
        return $actor->can(Permissions::PAGES_REJECT_REVIEW);
    }
}
