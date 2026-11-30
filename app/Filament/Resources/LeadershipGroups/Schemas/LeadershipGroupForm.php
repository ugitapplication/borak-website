<?php

namespace App\Filament\Resources\LeadershipGroups\Schemas;

use App\Models\LeadershipGroup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LeadershipGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                Section::make('Group')
                    ->description('How leadership records are grouped on the public leadership page. Groups are managed here — no code change is needed to rename one or add a new one.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->unique(ignoreRecord: true)
                            ->helperText('Shown as the section heading on the public leadership page, for example “Board of Directors”.')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->helperText('Lowercase letters, numbers and single hyphens. Used in page filters and block settings.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Shown under the group name on the public leadership page. For the board group, this is the introduction visitors read first.')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first. The board group usually comes first.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive groups cannot be selected for new leadership records. People already in this group stay visible.'),
                        Toggle::make('is_board')
                            ->label('This is the board')
                            ->helperText('Only one group is the board. Board members can chair and sit on committees, and the board page shows this group. Marking this group moves the board flag here from the current board group.')
                            ->live(),
                    ])
                    ->columns(2),
                ...($record instanceof LeadershipGroup ? [
                    Section::make('Where this group is used')
                        ->schema([
                            Placeholder::make('usage')
                                ->label('')
                                ->content(fn (): string => $record->people()->withTrashed()->count() === 0
                                    ? 'No leadership records use this group yet. It can be deleted safely.'
                                    : $record->people()->withTrashed()->count().' leadership record(s) use this group, including soft-deleted ones. Move them to another group before deleting it.'),
                        ]),
                ] : []),
            ]);
    }
}
