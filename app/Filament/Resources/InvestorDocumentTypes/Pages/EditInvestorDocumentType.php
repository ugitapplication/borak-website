<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Pages;

use App\Filament\Resources\InvestorDocumentTypes\InvestorDocumentTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditInvestorDocumentType extends EditRecord
{
    protected static string $resource = InvestorDocumentTypeResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (): bool => $this->getRecord()->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (): bool => ! $this->getRecord()->trashed()),
        ];
    }
}
