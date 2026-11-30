<?php

namespace App\Filament\Resources\LeadershipGroups\Pages;

use App\Filament\Resources\LeadershipGroups\LeadershipGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLeadershipGroup extends CreateRecord
{
    protected static string $resource = LeadershipGroupResource::class;

    public static bool $formActionsAreSticky = true;
}
