<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize('update')
                ->visible(fn (Project $record): bool => ! $record->trashed()),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (Project $record): string => ProjectResource::getUrl('history', ['record' => $record]))
                ->visible(fn (Project $record): bool => ! $record->trashed())
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Project $record): bool => $record->trashed()),
        ];
    }
}
