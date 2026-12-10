<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Pages;

use App\Filament\Resources\InvestorDocumentTypes\InvestorDocumentTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvestorDocumentTypes extends ListRecords
{
    protected static string $resource = InvestorDocumentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
