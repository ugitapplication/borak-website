<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Roles;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role')
                    ->schema([
                        TextEntry::make('name')
                            ->formatStateUsing(fn (string $state): string => str($state)->headline()->toString()),
                        IconEntry::make('is_system')
                            ->label('System role')
                            ->state(fn (Role $record): bool => Roles::isSystem($record->name))
                            ->boolean(),
                        TextEntry::make('users_count')
                            ->label('Users'),
                        TextEntry::make('permissions.name')
                            ->label('Permissions')
                            ->badge(),
                    ])
                    ->columns(2),
                Section::make('Timestamps')
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->dateTime(),
                    ])
                    ->columns(2),
            ]);
    }
}
