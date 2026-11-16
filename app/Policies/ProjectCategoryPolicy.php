<?php

namespace App\Policies;

use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Permissions;

class ProjectCategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::PROJECT_CATEGORIES_VIEW);
    }

    public function view(User $actor, ProjectCategory $category): bool
    {
        return $actor->can(Permissions::PROJECT_CATEGORIES_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::PROJECT_CATEGORIES_CREATE);
    }

    public function update(User $actor, ProjectCategory $category): bool
    {
        return $actor->can(Permissions::PROJECT_CATEGORIES_UPDATE);
    }

    public function delete(User $actor, ProjectCategory $category): bool
    {
        // Referenced-category blocking is enforced by the delete action
        // itself (see HandlesCategoryDeletion) so the user receives an
        // actionable message. The permission below is still required.
        return $actor->can(Permissions::PROJECT_CATEGORIES_DELETE);
    }

    public function restore(User $actor, ProjectCategory $category): bool
    {
        // Restoring a category keeps every existing project reference intact.
        return $this->update($actor, $category);
    }
}
