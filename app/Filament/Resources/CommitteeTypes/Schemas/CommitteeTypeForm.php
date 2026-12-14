<?php

namespace App\Filament\Resources\CommitteeTypes\Schemas;

use App\Models\CommitteeType;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CommitteeTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                Section::make('Committee type')
                    ->description('How committees are grouped on the public governance pages. Types are managed here — no code change is needed to rename one or add a new one.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->unique(ignoreRecord: true)
                            ->helperText('Shown as a small label above the committee name on the public governance pages, only when it differs from the committee name.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Internal note for admins — not shown on the public site.')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive types cannot be selected for new committees. Committees already of this type stay visible.'),
                    ])
                    ->columns(2),
                ...($record instanceof CommitteeType ? [
                    Section::make('Where this type is used')
                        ->schema([
                            Placeholder::make('usage')
                                ->label('')
                                ->content(fn (): string => $record->committees()->withTrashed()->count() === 0
                                    ? 'No committees use this type yet. It can be deleted safely.'
                                    : $record->committees()->withTrashed()->count().' committee(s) use this type, including soft-deleted ones. Move them to another type before deleting it.'),
                        ]),
                ] : []),
            ]);
    }
}
