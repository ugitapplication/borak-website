<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewJobApplication extends ViewRecord
{
    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadCv')
                ->label('Download CV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->authorize('view')
                ->url(fn (JobApplication $record): string => route('admin.job-applications.cv', $record))
                ->openUrlInNewTab(),
            Action::make('markReviewed')
                ->label('Mark reviewed')
                ->icon('heroicon-o-check')
                ->authorize('update')
                ->visible(fn (JobApplication $record): bool => $record->isNew() && ! $record->trashed())
                ->action(function (JobApplication $record): void {
                    $user = auth()->user();

                    if ($user !== null) {
                        $record->markReviewed($user);
                    }
                }),
            EditAction::make()
                ->authorize('update')
                ->visible(fn (JobApplication $record): bool => ! $record->trashed()),
            RestoreAction::make()
                ->authorize('delete')
                ->visible(fn (JobApplication $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (JobApplication $record): bool => ! $record->trashed()),
        ];
    }
}
