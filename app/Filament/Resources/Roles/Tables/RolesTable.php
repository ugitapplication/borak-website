<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Support\Roles;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->formatStateUsing(fn (string $state): string => str($state)->headline()->toString())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('is_system')
                    ->label('Type')
                    ->state(fn (Role $record): string => Roles::isSystem($record->name) ? 'System' : 'Custom')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'System' ? 'warning' : 'gray'),
                TextColumn::make('users_count')
                    ->label('Users')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label('Permissions')
                    ->numeric()
                    ->sortable(),
                ViewColumn::make('permissions')
                    ->label('Assigned permissions')
                    ->view('filament.roles.tables.permissions-column')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
