<?php

namespace App\Filament\Resources\LeadershipGroups\Pages;

use App\Filament\Resources\LeadershipGroups\LeadershipGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeadershipGroups extends ListRecords
{
    protected static string $resource = LeadershipGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
