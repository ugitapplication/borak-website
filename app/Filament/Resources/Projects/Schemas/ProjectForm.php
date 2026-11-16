<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Filament\Projects\MediaPicker\ProjectDocumentPickerTable;
use App\Filament\Projects\MediaPicker\ProjectImagePickerTable;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Rules\ValidProjectCategory;
use App\Rules\ValidProjectSlug;
use App\Support\Permissions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')
                    ->description('Name, address and grouping of the project.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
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
                            ->rule(new ValidProjectSlug)
                            ->helperText('The public URL will use this slug.')
                            ->live(onBlur: true),
                        TextInput::make('code')
                            ->label('Project code')
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->helperText('Optional. Must be unique across projects when present.'),
                        Select::make('category_id')
                            ->label('Category')
                            ->options(fn (?Project $record): array => self::categoryOptions($record))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required()
                            ->rule(fn (?Project $record): ValidProjectCategory => new ValidProjectCategory($record))
                            ->helperText('Inactive categories cannot be selected for projects.'),
                    ])
                    ->columns(2),
                Section::make('Descriptions')
                    ->description('Short summary shown in listings; detailed body with embedded Media Library images.')
                    ->schema([
                        Textarea::make('short_description')
                            ->label('Short description')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->helperText('Required before a project can be published.'),
                        RichEditor::make('detailed_description')
                            ->label('Detailed description')
                            ->fileAttachments(false)
                            ->plugins([MediaImagePlugin::make()])
                            ->helperText('Use the image button to embed public images from the Media Library. Stored IDs are re-validated on save.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Project details')
                    ->description('Physical characteristics of the development.')
                    ->schema([
                        Select::make('project_status')
                            ->label('Project status')
                            ->options(ProjectStatus::options())
                            ->default(ProjectStatus::Upcoming->value)
                            ->required()
                            ->native(false),
                        TextInput::make('address')
                            ->maxLength(255),
                        TextInput::make('city')
                            ->maxLength(100),
                        TextInput::make('area')
                            ->maxLength(100),
                        TextInput::make('land_area_value')
                            ->label('Land area')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999999.99)
                            ->rule('decimal:0,2')
                            ->helperText('e.g. 1234.56'),
                        Select::make('land_area_unit')
                            ->label('Land area unit')
                            ->options(LandAreaUnit::options())
                            ->default(LandAreaUnit::Sqft->value)
                            ->native(false),
                        TextInput::make('building_count')
                            ->label('Buildings')
                            ->integer()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(65535),
                        TextInput::make('floor_count')
                            ->label('Floors')
                            ->integer()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->helperText('All floors, including basements. Enter the total number.'),
                        TextInput::make('floor_label')
                            ->label('Floor label')
                            ->maxLength(50)
                            ->rule('regex:/^[^<>&"\'\\\\\x00-\x1F\x7F]*$/u')
                            ->helperText('Free text such as "G+11" or "B2+G+12". No markup or control characters.'),
                        TextInput::make('basement_count')
                            ->label('Basements')
                            ->integer()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(65535),
                        TextInput::make('total_units')
                            ->label('Total units (apartments/shops)')
                            ->integer()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(4294967295),
                        TextInput::make('parking_info')
                            ->label('Parking')
                            ->maxLength(255),
                        TextInput::make('architect')
                            ->maxLength(255),
                        TextInput::make('rajuk_approval_ref')
                            ->label('RAJUK approval ref')
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make('Media')
                    ->description('Cover and gallery are public images; brochures and documents are public PDFs. Selection order sets the gallery display order.')
                    ->schema([
                        TableSelect::make('cover')
                            ->label('Cover image')
                            ->tableConfiguration(ProjectImagePickerTable::class)
                            ->helperText('Single public image.'),
                        Repeater::make('gallery')
                            ->label('Gallery')
                            ->defaultItems(0)
                            ->schema([
                                TableSelect::make('media_id')
                                    ->label('Image')
                                    ->tableConfiguration(ProjectImagePickerTable::class)
                                    ->required(),
                            ])
                            ->reorderable()
                            ->addActionLabel('Add image')
                            ->columnSpanFull()
                            ->helperText('Drag to reorder. Display order starts from the first image.'),
                        Repeater::make('floor_plans')
                            ->label('Floor plans')
                            ->defaultItems(0)
                            ->schema([
                                TableSelect::make('media_id')
                                    ->label('Floor plan image')
                                    ->tableConfiguration(ProjectImagePickerTable::class)
                                    ->required(),
                            ])
                            ->reorderable()
                            ->addActionLabel('Add floor plan')
                            ->columnSpanFull()
                            ->helperText('Drag to reorder. Display order starts from the first image.'),
                        TableSelect::make('brochures')
                            ->label('Brochures')
                            ->tableConfiguration(ProjectDocumentPickerTable::class)
                            ->multiple()
                            ->columnSpanFull()
                            ->helperText('Public PDFs.'),
                        TableSelect::make('documents')
                            ->label('Documents')
                            ->tableConfiguration(ProjectDocumentPickerTable::class)
                            ->multiple()
                            ->columnSpanFull()
                            ->helperText('Public PDFs.'),
                    ]),
                Section::make('Presentation')
                    ->description('Optional featured flag and ordering for listings.')
                    ->schema([
                        Toggle::make('is_featured')
                            ->label('Featured project'),
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                    ])
                    ->columns(2),
                Section::make('SEO')
                    ->description('Optional metadata used by search engines and social previews.')
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('SEO title')
                            ->maxLength(60)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('seo_title'),
                                'Falls back to the project name. Recommended: up to 60 characters.',
                            )),
                        TextInput::make('seo_description')
                            ->label('SEO description')
                            ->maxLength(320)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('seo_description'),
                                'Falls back to the short description. Recommended: up to 160 characters.',
                            )),
                        TextInput::make('canonical_url')
                            ->label('Canonical URL')
                            ->url()
                            ->maxLength(2048)
                            ->helperText('Leave blank to use the project public URL.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Publication')
                    ->description('Drafts stay private. Publishing makes the project visible on the site.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Save the draft first, then use the Publish action.'
                                : 'You can save drafts. A user with publish permission must publish the project.'),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Categories offered for selection: active ones only, plus the record's
     * own (possibly inactive) category when editing.
     *
     * @return array<int, string>
     */
    private static function categoryOptions(?Project $record): array
    {
        return ProjectCategory::query()
            ->where(function ($query) use ($record): void {
                $query->active();

                if ($record?->exists && $record->category_id) {
                    $query->orWhere('id', $record->category_id);
                }
            })
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private static function publishOptions(): array
    {
        if (self::canPublish()) {
            return PublicationStatus::options();
        }

        return [PublicationStatus::Draft->value => PublicationStatus::Draft->label()];
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PROJECTS_PUBLISH);
    }

    private static function characterGuidance(mixed $value, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.' characters)';
    }
}
