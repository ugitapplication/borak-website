<?php

namespace App\Policies;

use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Permissions;

class InvestorDocumentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_VIEW);
    }

    public function view(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_CREATE);
    }

    public function update(User $actor, InvestorDocument $document): bool
    {
        if (! $actor->can(Permissions::INVESTOR_DOCUMENTS_UPDATE)) {
            return false;
        }

        // Without the publish capability, an editor may only change drafts.
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH) || $document->isDraft();
    }

    public function delete(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_DELETE);
    }

    public function restore(User $actor, InvestorDocument $document): bool
    {
        return $this->update($actor, $document);
    }

    public function publish(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH)
            && ($document->isDraft() || $document->isScheduled() || $document->isChanged());
    }

    public function schedule(User $actor, InvestorDocument $document): bool
    {
        return $this->publish($actor, $document);
    }

    public function cancelSchedule(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH)
            && $document->isScheduled();
    }

    public function unpublish(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH)
            && $document->isPublished();
    }

    public function submitReview(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_UPDATE);
    }

    public function approveReview(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_APPROVE);
    }

    public function requestChanges(User $actor, InvestorDocument $document): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENTS_REJECT_REVIEW);
    }
}
