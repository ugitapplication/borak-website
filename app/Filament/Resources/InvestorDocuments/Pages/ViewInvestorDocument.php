<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInvestorDocument extends ViewRecord
{
    protected static string $resource = InvestorDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize('update')
                ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (InvestorDocument $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
        ];
    }
}
