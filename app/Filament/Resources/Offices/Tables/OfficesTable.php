<?php

namespace App\Filament\Resources\Offices\Tables;

use App\Enums\OfficeType;
use App\Models\Office;
use Filament\Actions\Action;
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

class OfficesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('display_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof OfficeType ? $state->label() : '—')
                    ->toggleable(),
                TextColumn::make('address')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('phone')
                    ->toggleable(),
                TextColumn::make('email')
                    ->toggleable(),
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('display_order')
                    ->label('Display order')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(OfficeType::options()),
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
                    ->authorize('update'),
                Action::make('markPrimary')
                    ->label('Make primary')
                    ->icon(Heroicon::OutlinedStar)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Office $record): bool => ! $record->is_primary)
                    ->authorize('update')
                    ->action(function (Office $record): void {
                        Gate::authorize('update', $record);

                        $record->update(['is_primary' => true]);

                        Notification::make()
                            ->success()
                            ->title('Primary office updated')
                            ->body($record->name.' is now the primary office.')
                            ->send();
                    }),
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (Office $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete'),
            ]);
    }
}
