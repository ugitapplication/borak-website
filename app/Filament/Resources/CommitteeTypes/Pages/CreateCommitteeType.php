<?php

namespace App\Filament\Resources\CommitteeTypes\Pages;

use App\Filament\Resources\CommitteeTypes\CommitteeTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCommitteeType extends CreateRecord
{
    protected static string $resource = CommitteeTypeResource::class;

    public static bool $formActionsAreSticky = true;
}
