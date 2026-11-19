<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;
use App\Support\Permissions;

class RedirectPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::REDIRECTS_VIEW);
    }

    public function view(User $actor, Redirect $redirect): bool
    {
        return $actor->can(Permissions::REDIRECTS_VIEW);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::REDIRECTS_CREATE);
    }

    public function update(User $actor, Redirect $redirect): bool
    {
        return $actor->can(Permissions::REDIRECTS_UPDATE);
    }

    public function delete(User $actor, Redirect $redirect): bool
    {
        return $actor->can(Permissions::REDIRECTS_DELETE);
    }
}
