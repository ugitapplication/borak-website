<?php

namespace App\Filament\Resources\CareerContents\Tables;

use App\Enums\CareerContentType;
use App\Models\CareerContent;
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

class CareerContentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('type')
                    ->label('Section')
                    ->badge()
                    ->formatStateUsing(fn (CareerContentType $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Heading')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('body')
                    ->label('Text')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Visible')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Section')
                    ->options(CareerContentType::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (CareerContent $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (CareerContent $record): bool => ! $record->trashed()),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (CareerContent $record): bool => $record->trashed()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
