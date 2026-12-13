<?php

namespace App\Filament\Resources\LeadershipGroups\Tables;

use App\Filament\Resources\LeadershipGroups\Concerns\HandlesGroupDeletion;
use App\Models\LeadershipGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class LeadershipGroupsTable
{
    use HandlesGroupDeletion;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Web address')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('people_count')
                    ->label('People')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('sort_order')
                    ->label('Display order')
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_board')
                    ->label('Board')
                    ->boolean()
                    ->tooltip('The board group: its members can chair and sit on committees.'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
                SelectFilter::make('is_board')
                    ->label('Board')
                    ->options([
                        1 => 'Board group',
                        0 => 'Other groups',
                    ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (LeadershipGroup $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (LeadershipGroup $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                        ->icon(fn (LeadershipGroup $record): Heroicon => $record->is_active
                            ? Heroicon::OutlinedEyeSlash
                            : Heroicon::OutlinedEye)
                        ->color(fn (LeadershipGroup $record): string => $record->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->visible(fn (LeadershipGroup $record): bool => ! $record->trashed())
                        ->authorize('update')
                        ->action(function (LeadershipGroup $record): void {
                            Gate::authorize('update', $record);

                            $record->update(['is_active' => ! $record->is_active]);

                            Notification::make()
                                ->success()
                                ->title($record->is_active ? 'Group activated' : 'Group deactivated')
                                ->body($record->is_active
                                    ? 'The group can now be selected for leadership records.'
                                    : 'The group is no longer selectable for new leadership records. Existing people stay visible.')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (LeadershipGroup $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (LeadershipGroup $record): bool => ! $record->trashed())
                        ->before(static function (DeleteAction $action, LeadershipGroup $record): void {
                            self::preventDeletingAReferencedGroup($action, $record);
                        }),
                ]),
            ]);
    }
}
