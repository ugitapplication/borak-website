<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\InvestorDocuments\Widgets\InvestorDocumentsAttentionWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvestorDocuments extends ListRecords
{
    protected static string $resource = InvestorDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            InvestorDocumentsAttentionWidget::class,
        ];
    }
}
