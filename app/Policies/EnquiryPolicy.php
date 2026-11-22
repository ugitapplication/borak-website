<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;
use App\Support\Permissions;

class EnquiryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::ENQUIRIES_VIEW);
    }

    public function view(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can(Permissions::ENQUIRIES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::ENQUIRIES_CREATE);
    }

    public function update(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can(Permissions::ENQUIRIES_UPDATE);
    }

    public function delete(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can(Permissions::ENQUIRIES_DELETE);
    }

    public function restore(User $actor, Enquiry $enquiry): bool
    {
        return $actor->can(Permissions::ENQUIRIES_DELETE);
    }
}
