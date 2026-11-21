<?php

namespace App\Policies;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\Permissions;

class CompanyProfilePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_VIEW);
    }

    public function view(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_VIEW);
    }

    public function update(User $actor, CompanyProfile $profile): bool
    {
        if (! $actor->can(Permissions::COMPANY_PROFILE_UPDATE)) {
            return false;
        }

        // Without the publish capability an editor may only change drafts.
        // Editing live content would otherwise stage unapproved changes on a
        // publicly visible record.
        return $actor->can(Permissions::COMPANY_PROFILE_PUBLISH) || $profile->isDraft();
    }

    public function publish(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_PUBLISH)
            && ($profile->isDraft() || $profile->isScheduled());
    }

    public function schedule(User $actor, CompanyProfile $profile): bool
    {
        return $this->publish($actor, $profile);
    }

    public function cancelSchedule(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_PUBLISH)
            && $profile->isScheduled();
    }

    public function unpublish(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_PUBLISH)
            && $profile->isPublished();
    }

    public function submitReview(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_SUBMIT_REVIEW);
    }

    public function approveReview(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_APPROVE);
    }

    public function requestChanges(User $actor, CompanyProfile $profile): bool
    {
        return $actor->can(Permissions::COMPANY_PROFILE_REJECT_REVIEW);
    }
}
