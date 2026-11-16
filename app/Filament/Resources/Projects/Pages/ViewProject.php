<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Project $record): bool => $record->trashed()),
            EditAction::make()
                ->authorize('update')
                ->visible(fn (Project $record): bool => ! $record->trashed()),
        ];
    }
}
