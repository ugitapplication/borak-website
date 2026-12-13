<?php

namespace App\Filament\Resources\CommitteeTypes\Tables;

use App\Filament\Resources\CommitteeTypes\Concerns\HandlesTypeDeletion;
use App\Models\CommitteeType;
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

class CommitteeTypesTable
{
    use HandlesTypeDeletion;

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
                TextColumn::make('committees_count')
                    ->label('Committees')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('sort_order')
                    ->label('Display order')
                    ->sortable()
                    ->toggleable(),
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
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (CommitteeType $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (CommitteeType $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                        ->icon(fn (CommitteeType $record): Heroicon => $record->is_active
                            ? Heroicon::OutlinedEyeSlash
                            : Heroicon::OutlinedEye)
                        ->color(fn (CommitteeType $record): string => $record->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->visible(fn (CommitteeType $record): bool => ! $record->trashed())
                        ->authorize('update')
                        ->action(function (CommitteeType $record): void {
                            Gate::authorize('update', $record);

                            $record->update(['is_active' => ! $record->is_active]);

                            Notification::make()
                                ->success()
                                ->title($record->is_active ? 'Type activated' : 'Type deactivated')
                                ->body($record->is_active
                                    ? 'The type can now be selected for committees.'
                                    : 'The type is no longer selectable for new committees. Existing committees stay visible.')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (CommitteeType $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (CommitteeType $record): bool => ! $record->trashed())
                        ->before(static function (DeleteAction $action, CommitteeType $record): void {
                            self::preventDeletingAReferencedType($action, $record);
                        }),
                ]),
            ]);
    }
}
