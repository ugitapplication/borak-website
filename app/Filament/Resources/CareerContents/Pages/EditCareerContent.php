<?php

namespace App\Filament\Resources\CareerContents\Pages;

use App\Filament\Resources\CareerContents\CareerContentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareerContent extends EditRecord
{
    protected static string $resource = CareerContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
