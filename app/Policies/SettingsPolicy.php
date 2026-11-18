<?php

namespace App\Policies;

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Permissions;

class SettingsPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::SETTINGS_VIEW);
    }

    public function view(User $actor, SiteSetting $setting): bool
    {
        return $actor->can(Permissions::SETTINGS_VIEW);
    }

    public function update(User $actor, SiteSetting $setting): bool
    {
        return $actor->can(Permissions::SETTINGS_UPDATE);
    }
}
