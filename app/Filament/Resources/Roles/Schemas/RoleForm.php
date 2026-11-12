<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Permissions;
use App\Support\Roles;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role')
                    ->description('Role names are used in code and should stay stable.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(125)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?Role $record): bool => $record !== null && Roles::isSystem($record->name))
                            ->helperText(fn (?Role $record): ?string => $record !== null && Roles::isSystem($record->name)
                                ? 'System role names cannot be changed.'
                                : null),
                    ]),
                Section::make('User permissions')
                    ->description('Controls access to user management actions.')
                    ->schema([
                        CheckboxList::make('user_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::userOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'users.'))
                            ->columns(2),
                    ]),
                Section::make('Role permissions')
                    ->description('Controls access to roles and permission management.')
                    ->schema([
                        CheckboxList::make('role_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::roleOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'roles.'))
                            ->columns(2),
                    ]),
                Section::make('Page permissions')
                    ->description('Controls access to page management and publishing.')
                    ->schema([
                        CheckboxList::make('page_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::pageOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'pages.'))
                            ->columns(2),
                    ]),
                Section::make('Media permissions')
                    ->description('Controls access to the media library.')
                    ->schema([
                        CheckboxList::make('media_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::mediaOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'media.'))
                            ->columns(2),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function permissionState(?Role $record, string $prefix): array
    {
        return $record?->permissions
            ->pluck('name')
            ->filter(fn (string $name): bool => str_starts_with($name, $prefix))
            ->values()
            ->all() ?? [];
    }
}
