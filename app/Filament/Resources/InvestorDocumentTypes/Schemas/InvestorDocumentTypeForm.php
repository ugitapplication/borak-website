<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Schemas;

use App\Models\InvestorDocumentType;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class InvestorDocumentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                Section::make('Document type')
                    ->description('How investor documents are grouped on the public Investors and Governance pages. Types are managed here — no code change is needed to rename one or add a new one.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->unique(ignoreRecord: true)
                            ->helperText('Shown as the badge on the public document card, for example “Annual report”.')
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
                            ->helperText('Lowercase letters, numbers and single hyphens. Used to match documents to their type.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Shown under the type name in this manager.')
                            ->columnSpanFull(),
                        Select::make('scope')
                            ->label('Area')
                            ->options(InvestorDocumentType::scopeOptions())
                            ->default(InvestorDocumentType::SCOPE_INVESTORS)
                            ->required()
                            ->native(false)
                            ->helperText('Investors types list under Investors, Governance types under Governance. “Investors & Governance” types can be used for both.'),
                        Select::make('hub')
                            ->label('Public page')
                            ->options(InvestorDocumentType::hubOptions())
                            ->nullable()
                            ->native(false)
                            ->helperText('The public page that lists this type’s documents. Leave blank and the type’s documents are filed in the admin only, until a page is chosen here.'),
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
                            ->helperText('Inactive types cannot be selected for new documents. Documents already of this type stay visible.'),
                    ])
                    ->columns(2),
                ...($record instanceof InvestorDocumentType ? [
                    Section::make('Where this type is used')
                        ->schema([
                            Placeholder::make('usage')
                                ->label('')
                                ->content(fn (): string => $record->documents()->withTrashed()->count() === 0
                                    ? 'No documents use this type yet. It can be deleted safely.'
                                    : $record->documents()->withTrashed()->count().' document(s) use this type, including soft-deleted ones. Move them to another type before deleting it.'),
                        ]),
                ] : []),
            ]);
    }
}
