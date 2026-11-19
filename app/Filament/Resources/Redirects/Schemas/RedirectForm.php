<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Enums\RedirectStatusCode;
use App\Models\Redirect;
use App\Rules\UniqueRedirectSource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Redirect')
                    ->description('Retire or move a public URL. Real application routes always take precedence over a redirect.')
                    ->schema([
                        TextInput::make('source_path')
                            ->label('Source path')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->placeholder('/old-page')
                            ->helperText('The public path to intercept. Stored lowercase, with a leading slash and no trailing slash.')
                            ->rule(fn (?Redirect $record): UniqueRedirectSource => new UniqueRedirectSource($record?->getKey())),
                        Select::make('status_code')
                            ->label('Response')
                            ->options(RedirectStatusCode::options())
                            ->default(RedirectStatusCode::PermanentlyMoved->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText('Use 301 for a permanent move, 302 for a temporary one, or 410 to retire a URL without a destination.'),
                        TextInput::make('target_url')
                            ->label('Destination')
                            ->maxLength(2048)
                            ->required(fn (Get $get): bool => (int) $get('status_code') !== RedirectStatusCode::Gone->value)
                            ->visible(fn (Get $get): bool => (int) $get('status_code') !== RedirectStatusCode::Gone->value)
                            ->dehydrated(fn (Get $get): bool => (int) $get('status_code') !== RedirectStatusCode::Gone->value)
                            ->placeholder('/company')
                            ->helperText('A site path (/example) or a full http(s) address. Query parameters are carried over unless the destination defines its own.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive rules stay stored but serve nothing.'),
                        TextInput::make('note')
                            ->label('Internal note')
                            ->maxLength(255)
                            ->helperText('Optional context for other editors. Never shown publicly.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
