<?php

namespace App\Filament\Resources\Offices\Schemas;

use App\Enums\OfficeType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OfficeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Office')
                    ->description('A public location shown on the contact page. Only one office can be primary.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Office name')
                            ->required()
                            ->maxLength(150)
                            ->autofocus(),
                        Select::make('type')
                            ->label('Office type')
                            ->options(OfficeType::options())
                            ->default(OfficeType::Registered->value)
                            ->required()
                            ->native(false),
                        Textarea::make('address')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('phone')
                            ->maxLength(50),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('business_hours')
                            ->label('Business hours')
                            ->maxLength(255)
                            ->placeholder('Sun–Thu, 9:00–18:00')
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->rules(['decimal:0,7'])
                            ->nullable(),
                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->rules(['decimal:0,7'])
                            ->nullable(),
                        Toggle::make('is_primary')
                            ->label('Primary office')
                            ->default(false)
                            ->helperText('Only one office can be primary; saving this office clears the designation on the others.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive offices stay stored but are hidden on the public contact page.'),
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                    ])
                    ->columns(2),
            ]);
    }
}
