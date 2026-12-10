<?php

namespace App\Policies;

use App\Models\InvestorDocumentType;
use App\Models\User;
use App\Support\Permissions;

class InvestorDocumentTypePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENT_TYPES_VIEW);
    }

    public function view(User $actor, InvestorDocumentType $type): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENT_TYPES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENT_TYPES_CREATE);
    }

    public function update(User $actor, InvestorDocumentType $type): bool
    {
        return $actor->can(Permissions::INVESTOR_DOCUMENT_TYPES_UPDATE);
    }

    public function delete(User $actor, InvestorDocumentType $type): bool
    {
        // Referenced-type blocking is enforced by the delete action
        // itself (see HandlesTypeDeletion) so the user receives an
        // actionable message. The permission below is still required.
        return $actor->can(Permissions::INVESTOR_DOCUMENT_TYPES_DELETE);
    }

    public function restore(User $actor, InvestorDocumentType $type): bool
    {
        // Restoring a type keeps every existing document reference intact.
        return $this->update($actor, $type);
    }
}
