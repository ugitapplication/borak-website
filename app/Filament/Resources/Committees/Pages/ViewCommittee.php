<?php

namespace App\Filament\Resources\Committees\Pages;

use App\Filament\Resources\Committees\CommitteeResource;
use App\Models\Committee;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCommittee extends ViewRecord
{
    protected static string $resource = CommitteeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize('update')
                ->visible(fn (Committee $record): bool => ! $record->trashed()),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Committee $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Committee $record): bool => ! $record->trashed()),
        ];
    }
}
