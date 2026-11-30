<?php

namespace App\Filament\Resources\CommitteeTypes\Pages;

use App\Filament\Resources\CommitteeTypes\CommitteeTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCommitteeTypes extends ListRecords
{
    protected static string $resource = CommitteeTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
