<?php

namespace App\Filament\Resources\Redirects\Tables;

use App\Enums\RedirectStatusCode;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('source_path')
            ->columns([
                TextColumn::make('source_path')
                    ->label('Source path')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('status_code')
                    ->label('Response')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof RedirectStatusCode
                        ? (string) $state->value
                        : (string) $state)
                    ->color(fn (mixed $state): string => match (true) {
                        $state === RedirectStatusCode::Gone => 'danger',
                        $state === RedirectStatusCode::TemporarilyMoved => 'warning',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('target_url')
                    ->label('Destination')
                    ->placeholder('— retired —')
                    ->limit(48)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('hit_count')
                    ->label('Hits')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_hit_at')
                    ->label('Last hit')
                    ->since()
                    ->placeholder('Never')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Response')
                    ->options(RedirectStatusCode::options()),
                SelectFilter::make('is_active')
                    ->label('Active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update'),
                DeleteAction::make()
                    ->authorize('delete'),
            ]);
    }
}
