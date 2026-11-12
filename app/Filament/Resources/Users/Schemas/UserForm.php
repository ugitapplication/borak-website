<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\Roles;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->description('Identity and sign-in details for this user.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus(),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->revealable(false)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rule(Password::defaults())
                            ->confirmed()
                            ->maxLength(255)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Leave blank when editing to keep the current password.'),
                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable(false)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(false),
                    ])
                    ->columns(2),
                Section::make('Access')
                    ->description('Account status and role assignment.')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Account active')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record?->is(Auth::user()) ?? false)
                            ->helperText(fn (?User $record): ?string => $record?->is(Auth::user())
                                ? 'You cannot deactivate your own account.'
                                : null),
                        Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->options(fn (): array => Auth::user() instanceof User
                                ? Roles::assignableOptions(Auth::user())
                                : [])
                            ->required()
                            ->searchable()
                            ->preload()
                            ->formatStateUsing(fn (?User $record): array => $record?->roles->pluck('name')->all() ?? [])
                            ->disabled(fn (?User $record): bool => $record !== null
                                && $record->is(Auth::user())
                                && ! Auth::user()->hasRole(Roles::SUPER_ADMIN))
                            ->helperText(fn (?User $record): ?string => $record?->is(Auth::user())
                                && ! Auth::user()->hasRole(Roles::SUPER_ADMIN)
                                ? 'You cannot change your own role assignments.'
                                : null),
                    ])
                    ->columns(2),
            ]);
    }
}
