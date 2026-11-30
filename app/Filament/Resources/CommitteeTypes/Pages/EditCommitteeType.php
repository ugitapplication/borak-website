<?php

namespace App\Filament\Resources\CommitteeTypes\Pages;

use App\Filament\Resources\CommitteeTypes\CommitteeTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditCommitteeType extends EditRecord
{
    protected static string $resource = CommitteeTypeResource::class;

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
