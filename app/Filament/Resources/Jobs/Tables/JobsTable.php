<?php

namespace App\Filament\Resources\Jobs\Tables;

use App\Enums\JobType;
use App\Models\Job;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class JobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Job title')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('department')
                    ->label('Department')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label('Location')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (JobType $state): string => $state->label()),
                TextColumn::make('deadline')
                    ->label('Deadline')
                    ->date()
                    ->sortable()
                    ->placeholder('Rolling'),
                TextColumn::make('vacancies')
                    ->label('Openings')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (Job $record): string => static::statusLabel($record))
                    ->color(fn (Job $record): string => static::statusColor($record)),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->label('Department')
                    ->options(fn (): array => Job::query()->distinct()->pluck('department', 'department')->all()),
                SelectFilter::make('type')
                    ->label('Employment type')
                    ->options(JobType::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-check-circle')
                    ->authorize('publish')
                    ->visible(fn (Job $record): bool => ! $record->is_published && ! $record->trashed())
                    ->action(function (Job $record): void {
                        $record->update(['is_published' => true]);
                    }),
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon('heroicon-o-x-circle')
                    ->authorize('publish')
                    ->visible(fn (Job $record): bool => $record->is_published && ! $record->trashed())
                    ->action(function (Job $record): void {
                        $record->update(['is_published' => false]);
                    }),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Job $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Job $record): bool => ! $record->trashed()),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Job $record): bool => $record->trashed()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function statusLabel(Job $record): string
    {
        if ($record->trashed()) {
            return 'Deleted';
        }

        if (! $record->is_published) {
            return 'Draft';
        }

        if (! $record->is_open) {
            return 'Closed';
        }

        if ($record->deadline !== null && $record->deadline->isPast()) {
            return 'Deadline passed';
        }

        if ($record->isClosingSoon()) {
            return 'Closing soon';
        }

        return 'Published';
    }

    private static function statusColor(Job $record): string
    {
        return match (static::statusLabel($record)) {
            'Published' => 'success',
            'Closing soon' => 'warning',
            'Deadline passed' => 'danger',
            default => 'gray',
        };
    }
}
