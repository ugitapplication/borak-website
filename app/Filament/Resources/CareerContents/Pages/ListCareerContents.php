<?php

namespace App\Filament\Resources\CareerContents\Pages;

use App\Filament\Resources\CareerContents\CareerContentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCareerContents extends ListRecords
{
    protected static string $resource = CareerContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
