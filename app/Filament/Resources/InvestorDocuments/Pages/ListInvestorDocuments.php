<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\InvestorDocuments\Widgets\InvestorDocumentsAttentionWidget;
use App\Filament\Resources\InvestorDocumentTypes\InvestorDocumentTypeResource;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListInvestorDocuments extends ListRecords
{
    protected static string $resource = InvestorDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageTypes')
                ->label('Manage types')
                ->icon(Heroicon::OutlinedTag)
                ->url(InvestorDocumentTypeResource::getUrl('index'))
                ->visible(fn (): bool => Auth::user()?->can(Permissions::INVESTOR_DOCUMENT_TYPES_VIEW) ?? false),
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
