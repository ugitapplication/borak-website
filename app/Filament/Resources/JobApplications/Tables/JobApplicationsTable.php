<?php

namespace App\Filament\Resources\JobApplications\Tables;

use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class JobApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('ref')
                    ->label('Reference')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('job.title')
                    ->label('Role')
                    ->placeholder('General')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (JobApplicationStatus $state): string => $state->label())
                    ->color(fn (JobApplicationStatus $state): string => match ($state) {
                        JobApplicationStatus::New => 'warning',
                        JobApplicationStatus::Reviewed => 'success',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Applied')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(JobApplicationStatus::options()),
                SelectFilter::make('job')
                    ->label('Role')
                    ->relationship('job', 'title'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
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
                Action::make('downloadCv')
                    ->label('Download CV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize('view')
                    ->url(fn (JobApplication $record): string => route('admin.job-applications.cv', $record))
                    ->openUrlInNewTab(),
                ActionGroup::make([
                    EditAction::make()
                        ->authorize('update')
                        ->visible(fn (JobApplication $record): bool => ! $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (JobApplication $record): bool => ! $record->trashed()),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (JobApplication $record): bool => $record->trashed()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
