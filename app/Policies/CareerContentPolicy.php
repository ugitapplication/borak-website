<?php

namespace App\Policies;

use App\Models\CareerContent;
use App\Models\User;
use App\Support\Permissions;

class CareerContentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::CAREER_CONTENTS_VIEW);
    }

    public function view(User $actor, CareerContent $content): bool
    {
        return $actor->can(Permissions::CAREER_CONTENTS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::CAREER_CONTENTS_CREATE);
    }

    public function update(User $actor, CareerContent $content): bool
    {
        return $actor->can(Permissions::CAREER_CONTENTS_UPDATE);
    }

    public function delete(User $actor, CareerContent $content): bool
    {
        return $actor->can(Permissions::CAREER_CONTENTS_DELETE);
    }

    public function restore(User $actor, CareerContent $content): bool
    {
        // Restoring keeps the record as it was, so it follows update
        // semantics rather than delete ones.
        return $this->update($actor, $content);
    }

    public function forceDelete(User $actor, CareerContent $content): bool
    {
        return $this->delete($actor, $content);
    }
}
