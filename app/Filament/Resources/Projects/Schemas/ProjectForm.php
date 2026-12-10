<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\LandAreaUnit;
use App\Enums\ProgressCalculationMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PublicationStatus;
use App\Filament\Projects\MediaPicker\Components\ProjectMediaPickerField;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Amenity;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Rules\ValidProjectCategory;
use App\Rules\ValidProjectSlug;
use App\Support\Permissions;
use App\Support\Projects\ProjectAvailability;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();
        $imageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $documentTypes = ['application/pdf'];
        $maxKilobytes = (int) ceil(config('media.max_file_size', 50 * 1024 * 1024) / 1024);
        $maxSizeLabel = $maxKilobytes >= 1024
            ? ((string) (int) round($maxKilobytes / 1024)).' MB'
            : $maxKilobytes.' KB';

        $isLand = static fn (Get $get): bool => $get('type') === ProjectType::Land->value;
        $isNotLand = static fn (Get $get): bool => $get('type') !== ProjectType::Land->value;

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                self::publishChecklistSection(),
                Tabs::make('Project')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Basic Information')
                            ->schema([
                                Select::make('type')
                                    ->label('Project type')
                                    ->options(ProjectType::options())
                                    ->default(ProjectType::Apartment->value)
                                    ->required()
                                    ->native(false)
                                    ->live()
                                    ->helperText('What kind of project this is. Land projects hide the building fields and show land details instead.'),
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
                                    ->helperText('Optional. Must be unique across projects when present. Shown publicly as “Ref. {code}” next to the project name.'),
                                Select::make('category_id')
                                    ->label('Category')
                                    ->options(fn (?Project $record): array => self::categoryOptions($record))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required()
                                    ->live()
                                    ->rule(fn (?Project $record): ValidProjectCategory => new ValidProjectCategory($record))
                                    ->helperText('Inactive categories cannot be selected for projects.'),
                                Select::make('project_status')
                                    ->label('Project status')
                                    ->options(ProjectStatus::options())
                                    ->default(ProjectStatus::Upcoming->value)
                                    ->required()
                                    ->native(false)
                                    ->helperText('Project status — where the project stands. Independent of website publication.'),
                            ])
                            ->columns(2),
                        Tab::make('Location')
                            ->schema([
                                TextInput::make('address')
                                    ->label('Street address')
                                    ->maxLength(255)
                                    ->helperText('Street address, shown on the project page.')
                                    ->columnSpanFull(),
                                TextInput::make('area')
                                    ->maxLength(100)
                                    ->helperText('Area or neighbourhood.'),
                                TextInput::make('city')
                                    ->maxLength(100)
                                    ->helperText('City.'),
                                TextInput::make('postal_code')
                                    ->label('Postal code')
                                    ->maxLength(20)
                                    ->rule('regex:/^[A-Za-z0-9][A-Za-z0-9 \-]{0,19}$/')
                                    ->helperText('Optional. Letters, numbers, spaces and hyphens.'),
                                TextInput::make('google_maps_url')
                                    ->label('Google Maps link')
                                    ->url()
                                    ->maxLength(500)
                                    ->helperText('Optional. Paste the project\'s Google Maps link — when the coordinates below are empty, they are filled from the link on save. Typed coordinates always win.')
                                    ->columnSpanFull(),
                                TextInput::make('latitude')
                                    ->numeric()
                                    ->minValue(-90)
                                    ->maxValue(90)
                                    ->rule('decimal:0,7')
                                    ->live(onBlur: true)
                                    ->helperText('Optional. Used only when both coordinates are present.'),
                                TextInput::make('longitude')
                                    ->numeric()
                                    ->minValue(-180)
                                    ->maxValue(180)
                                    ->rule('decimal:0,7')
                                    ->live(onBlur: true)
                                    ->helperText('Optional. Used only when both coordinates are present.'),
                            ])
                            ->columns(2),
                        Tab::make('Project facts')
                            ->schema([
                                TextInput::make('land_area_value')
                                    ->label('Land area')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(9999999999.99)
                                    ->rule('decimal:0,2')
                                    ->helperText('Value in the unit selected next to it.'),
                                Select::make('land_area_unit')
                                    ->label('Land area unit')
                                    ->options(LandAreaUnit::options())
                                    ->default(LandAreaUnit::Sqft->value)
                                    ->native(false),
                                TextInput::make('unit_size_value')
                                    ->label('Unit size')
                                    ->numeric()
                                    ->minValue(0)
                                    ->rule('decimal:0,2')
                                    ->visible($isNotLand)
                                    ->helperText('Typical unit size, shown in Project facts. Leave blank if units vary — list them in Unit types instead.'),
                                Select::make('unit_size_unit')
                                    ->label('Unit size unit')
                                    ->options([
                                        'sqft' => 'sq ft',
                                        'sqm' => 'sq m',
                                    ])
                                    ->default('sqft')
                                    ->native(false)
                                    ->visible($isNotLand),
                                TextInput::make('space_size_min_value')
                                    ->label('Space Size (smallest)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->rule('decimal:0,2')
                                    ->visible($isNotLand)
                                    ->required(fn (Get $get): bool => filled($get('space_size_max_value')))
                                    ->helperText('Smallest space in the project. Enter both ends of the range — e.g. 3000 and 3500 sq ft — shown as "3,000 – 3,500 sq ft" on the project card and in Specifications. Leave blank if spaces do not vary or the size is not confirmed.'),
                                TextInput::make('space_size_max_value')
                                    ->label('Space Size (largest)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->rule('decimal:0,2')
                                    ->gte('space_size_min_value')
                                    ->visible($isNotLand)
                                    ->required(fn (Get $get): bool => filled($get('space_size_min_value')))
                                    ->helperText('Largest space in the project. Must not be smaller than the smallest.'),
                                Select::make('space_size_unit')
                                    ->label('Space Size unit')
                                    ->options([
                                        'sqft' => 'sq ft',
                                        'sqm' => 'sq m',
                                    ])
                                    ->default('sqft')
                                    ->native(false)
                                    ->visible($isNotLand),
                                TextInput::make('road_size_value')
                                    ->label('Road size')
                                    ->numeric()
                                    ->minValue(0)
                                    ->rule('decimal:0,2')
                                    ->helperText('Width of the road in front of the project, shown in Project facts. For land projects this is the plot road width.'),
                                Select::make('road_size_unit')
                                    ->label('Road size unit')
                                    ->options([
                                        'ft' => 'ft',
                                        'm' => 'm',
                                    ])
                                    ->default('ft')
                                    ->native(false),
                                TextInput::make('building_count')
                                    ->label('Buildings')
                                    ->integer()
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(65535)
                                    ->visible($isNotLand)
                                    ->helperText('Number of buildings in the development.'),
                                TextInput::make('floor_label')
                                    ->label('Floor label')
                                    ->maxLength(50)
                                    ->rule('regex:/^[^<>&"\'\\\\\x00-\x1F\x7F]*$/u')
                                    ->validationMessages([
                                        'regex' => 'Use plain text only — no angle brackets, ampersands or quotes.',
                                    ])
                                    ->visible($isNotLand)
                                    ->helperText('Free text such as "G+11" or "B2+G+12". No markup or control characters.'),
                                TextInput::make('total_units')
                                    ->label('Total units')
                                    ->integer()
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4294967295)
                                    ->visible($isNotLand)
                                    ->helperText('Apartments and/or shops across the development.'),
                                TextInput::make('parking_spaces')
                                    ->label('Parking spaces')
                                    ->integer()
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(4294967295)
                                    ->visible($isNotLand)
                                    ->helperText('Number of parking spaces, shown in At a Glance.'),
                                Section::make('Land details')
                                    ->description('Land-only fields. Road width goes in Road size above.')
                                    ->schema([
                                        TextInput::make('plot_no')
                                            ->label('Plot no.')
                                            ->maxLength(100)
                                            ->helperText('The plot number or identifier, as Sales lists it.'),
                                        TextInput::make('land_type')
                                            ->label('Land type')
                                            ->maxLength(100)
                                            ->placeholder('e.g. Residential')
                                            ->helperText('What kind of land this is.'),
                                        TextInput::make('facing')
                                            ->label('Facing')
                                            ->maxLength(100)
                                            ->placeholder('e.g. South-facing')
                                            ->helperText('Which direction the plot faces.'),
                                        TextInput::make('price_per_katha')
                                            ->label('Price per katha')
                                            ->numeric()
                                            ->minValue(0)
                                            ->rule('decimal:0,2')
                                            ->suffix('BDT')
                                            ->helperText('Price per katha in taka. Leave blank if the price is only confirmed per plot in Availability.'),
                                        TextInput::make('deed_mutation_status')
                                            ->label('Deed / mutation status')
                                            ->maxLength(100)
                                            ->placeholder('e.g. Mutation done')
                                            ->helperText('Deed and mutation status, as confirmed by Sales.'),
                                    ])
                                    ->columns(2)
                                    ->visible($isLand)
                                    ->columnSpanFull(),
                                DatePicker::make('construction_started_at')
                                    ->label('Construction start date')
                                    ->native(false)
                                    ->displayFormat('d M Y'),
                                DatePicker::make('expected_completion_at')
                                    ->label('Expected completion')
                                    ->native(false)
                                    ->displayFormat('d M Y')
                                    ->helperText('Shown as “Handover {month year}” until Actual completion is set.'),
                                DatePicker::make('actual_completion_at')
                                    ->label('Actual completion')
                                    ->native(false)
                                    ->displayFormat('d M Y')
                                    ->helperText('Shown as “Completed {month year}”. Set together with Project status = Completed.'),
                            ])
                            ->columns(2),
                        Tab::make('Additional Details')
                            ->schema([
                                TextInput::make('tagline')
                                    ->label('Tagline')
                                    ->maxLength(255)
                                    ->columnSpanFull()
                                    ->helperText('Optional. When filled, this is the big heading above the Overview on the project page. Leave blank for no heading.'),
                                Textarea::make('short_description')
                                    ->label('Short description')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->live(onBlur: true)
                                    ->columnSpanFull()
                                    ->helperText('Required before a project can be published. Shown in listings.'),
                                RichEditor::make('detailed_description')
                                    ->label('Detailed description')
                                    ->fileAttachments(false)
                                    ->plugins([MediaImagePlugin::make()])
                                    ->helperText('Use the image button to embed public images from the Media Library. Stored IDs are re-validated on save.')
                                    ->columnSpanFull(),
                                Repeater::make('highlights')
                                    ->label('Highlights')
                                    ->schema([
                                        TextInput::make('text')
                                            ->label('Highlight')
                                            ->required()
                                            ->maxLength(200),
                                    ])
                                    ->reorderable()
                                    ->maxItems(5)
                                    ->addActionLabel('Add highlight')
                                    ->defaultItems(0)
                                    ->helperText('Short takeaways shown in the Overview, one per line. Leave empty if none — the list hides when empty. Only enter facts Sales has verified.')
                                    ->columnSpanFull(),
                                TextInput::make('architect')
                                    ->maxLength(255)
                                    ->helperText('The architect or firm, shown in Project facts.'),
                                TextInput::make('rajuk_approval_ref')
                                    ->label('RAJUK approval ref')
                                    ->maxLength(255)
                                    ->helperText('The RAJUK approval reference, shown in Project facts. This is the only place for it — do not repeat it in Grouped specifications.'),
                                Repeater::make('specifications')
                                    ->label('Grouped specifications')
                                    ->schema([
                                        TextInput::make('group')
                                            ->label('Group name')
                                            ->required()
                                            ->maxLength(100),
                                        Repeater::make('items')
                                            ->label('Items')
                                            ->schema([
                                                TextInput::make('label')
                                                    ->hidden()
                                                    ->dehydratedWhenHidden()
                                                    ->dehydrateStateUsing(function (mixed $state, Get $get): ?string {
                                                        $choice = $get('label_choice');

                                                        if ($choice === 'custom') {
                                                            $custom = trim((string) $get('label_custom'));

                                                            return $custom === '' ? null : $custom;
                                                        }

                                                        if (is_string($choice) && $choice !== '') {
                                                            return $choice;
                                                        }

                                                        return is_string($state) && $state !== '' ? $state : null;
                                                    }),
                                                Select::make('label_choice')
                                                    ->label('Label')
                                                    ->options(self::specLabelOptions())
                                                    ->required()
                                                    ->native(false)
                                                    ->live()
                                                    ->dehydrated(false)
                                                    ->afterStateHydrated(function (Set $set, Get $get, ?string $state): void {
                                                        if (filled($state)) {
                                                            return;
                                                        }

                                                        $label = $get('label');

                                                        if (! is_string($label) || $label === '') {
                                                            return;
                                                        }

                                                        if (array_key_exists($label, self::specLabelOptions())) {
                                                            $set('label_choice', $label);

                                                            return;
                                                        }

                                                        $set('label_choice', 'custom');
                                                        $set('label_custom', $label);
                                                    }),
                                                TextInput::make('label_custom')
                                                    ->label('Custom label')
                                                    ->maxLength(100)
                                                    ->visible(fn (Get $get): bool => $get('label_choice') === 'custom')
                                                    ->required(fn (Get $get): bool => $get('label_choice') === 'custom')
                                                    ->dehydrated(false)
                                                    ->columnSpanFull()
                                                    ->afterStateHydrated(function (Set $set, Get $get, ?string $state): void {
                                                        if (filled($state)) {
                                                            return;
                                                        }

                                                        $label = $get('label');

                                                        if (! is_string($label) || $label === '') {
                                                            return;
                                                        }

                                                        if (! array_key_exists($label, self::specLabelOptions())) {
                                                            $set('label_custom', $label);
                                                        }
                                                    }),
                                                TextInput::make('value')
                                                    ->required()
                                                    ->maxLength(500),
                                            ])
                                            ->columns(2)
                                            ->reorderable()
                                            ->addActionLabel('Add specification item')
                                            ->defaultItems(0)
                                            ->columnSpanFull(),
                                    ])
                                    ->reorderable()
                                    ->addActionLabel('Add specification group')
                                    ->defaultItems(0)
                                    ->helperText('Any specification that is not a core field: structural engineer, lift count, generator capacity, etc. Do not duplicate core fields — Unit size, Space Size and Road size have their own fields in Project facts.')
                                    ->columnSpanFull(),
                                Repeater::make('payment_plan')
                                    ->label('Payment plan')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Stage')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('On booking'),
                                        TextInput::make('percent')
                                            ->label('Percent')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->suffix('%'),
                                        TextInput::make('note')
                                            ->label('Note')
                                            ->maxLength(255)
                                            ->placeholder('e.g. Within 30 days of booking'),
                                    ])
                                    ->columns(3)
                                    ->reorderable()
                                    ->addActionLabel('Add payment stage')
                                    ->defaultItems(0)
                                    ->helperText('How the buyer pays, stage by stage. Shown on the project page; leave empty if the plan is only discussed in person. Once every stage has a percent, the stages must total 100%.')
                                    ->columnSpanFull(),
                                Repeater::make('unit_types')
                                    ->label('Unit types')
                                    ->visible($isNotLand)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Type name')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('e.g. 3 Bedroom — Type A'),
                                        TextInput::make('bedrooms')
                                            ->integer()
                                            ->numeric()
                                            ->minValue(0),
                                        TextInput::make('bathrooms')
                                            ->integer()
                                            ->numeric()
                                            ->minValue(0),
                                        TextInput::make('size')
                                            ->label('Size')
                                            ->maxLength(100)
                                            ->placeholder('e.g. 1,450 – 1,620 sq ft'),
                                        Select::make('plan_media_id')
                                            ->label('Floor plan image')
                                            ->options(fn (): array => Media::query()
                                                ->where('mime_type', 'like', 'image/%')
                                                ->orderBy('title')
                                                ->get(['id', 'title', 'original_name'])
                                                ->mapWithKeys(fn (Media $media): array => [
                                                    $media->getKey() => filled($media->title) ? $media->title : (filled($media->original_name) ? $media->original_name : 'Media #'.$media->getKey()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->native(false)
                                            ->helperText('Choose a floor plan already uploaded in the Media tab. Shown fully, never cropped, in a 4:3 box (max 560 px tall). Use an image at least 1200 px on the long edge.'),
                                        TextInput::make('note')
                                            ->label('Note')
                                            ->maxLength(255),
                                    ])
                                    ->columns(3)
                                    ->reorderable()
                                    ->addActionLabel('Add unit type')
                                    ->defaultItems(0)
                                    ->helperText('The layouts a buyer can choose from. The plan image shows in this type’s panel on the project page.')
                                    ->columnSpanFull(),
                                Repeater::make('availability')
                                    ->label('Available for sale or rent')
                                    ->schema([
                                        TextInput::make('floor')
                                            ->label('Floor')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('e.g. Level 5'),
                                        TextInput::make('unit')
                                            ->label('Unit / space')
                                            ->maxLength(100)
                                            ->placeholder('e.g. Unit 5A'),
                                        TextInput::make('type')
                                            ->label('Type')
                                            ->maxLength(100)
                                            ->placeholder('e.g. 3 Bedroom'),
                                        TextInput::make('area')
                                            ->label('Area')
                                            ->maxLength(100)
                                            ->placeholder('e.g. 1,450 sq ft'),
                                        Select::make('status')
                                            ->label('Status')
                                            ->options([
                                                'Available' => 'Available',
                                                'Sold' => 'Sold',
                                                'Rented' => 'Rented',
                                            ])
                                            ->default('Available')
                                            ->native(false),
                                        TextInput::make('price')
                                            ->label('Price')
                                            ->maxLength(100)
                                            ->placeholder('e.g. BDT 2.5 crore')
                                            ->helperText('Leave blank for "Price on request". Never enter a price that has not been verified.'),
                                    ])
                                    ->columns(3)
                                    ->reorderable()
                                    ->collapsible()
                                    ->itemLabel(function (array $state): ?string {
                                        $parts = array_filter([$state['floor'] ?? null, $state['unit'] ?? null], fn (mixed $value): bool => filled($value));

                                        return $parts === [] ? null : implode(' — ', $parts);
                                    })
                                    ->addActionLabel('Add available floor or space')
                                    ->defaultItems(0)
                                    ->helperText('Which floors and spaces are available, sold or rented. Shown on the project page; leave empty if nothing is listed yet. For land projects, list plots here — put the plot number in Floor.')
                                    ->columnSpanFull(),
                                Repeater::make('landmarks')
                                    ->label('Nearby landmarks')
                                    ->schema([
                                        TextInput::make('name')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('e.g. Hazrat Shahjalal Intl Airport'),
                                        TextInput::make('distance')
                                            ->label('Distance / time')
                                            ->maxLength(100)
                                            ->placeholder('e.g. 25 min drive'),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Add landmark')
                                    ->defaultItems(0)
                                    ->helperText('Only list places whose distance you have verified.')
                                    ->columnSpanFull(),
                                TextInput::make('video_url')
                                    ->label('Video / virtual tour URL')
                                    ->url()
                                    ->maxLength(255)
                                    ->placeholder('https://www.youtube.com/watch?v=…')
                                    ->helperText('A YouTube or Vimeo link; shown as a watch link with the gallery.')
                                    ->columnSpanFull(),
                                Textarea::make('internal_source_note')
                                    ->label('Internal source note')
                                    ->rows(2)
                                    ->maxLength(1000)
                                    ->columnSpanFull()
                                    ->helperText('For the team only — never shown publicly. Record where these details came from, e.g. "Source: borakbd.com/projects.html". Leave a field blank instead of guessing it.'),
                                Section::make('Amenities')
                                    ->description('Assigned amenities appear on the public project page.')
                                    ->schema([
                                        Select::make('amenities')
                                            ->label('Amenities')
                                            ->options(fn (?Project $record): array => self::amenityOptions($record))
                                            ->multiple()
                                            ->searchable()
                                            ->preload()
                                            ->native(false)
                                            ->columnSpanFull()
                                            ->helperText('Assigned amenities appear on the public project page. Inactive amenities stay assigned but are hidden publicly.'),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                        Tab::make('Construction Progress')
                            ->visible($isNotLand)
                            ->schema([
                                Select::make('progress_calculation_mode')
                                    ->label('Overall progress calculation')
                                    ->options(ProgressCalculationMode::options())
                                    ->default(ProgressCalculationMode::Manual->value)
                                    ->native(false)
                                    ->live()
                                    ->helperText('Manual: the percentage below is used as-is. Automatic: the percentage is derived from weighted work items and cannot be edited directly.')
                                    ->columnSpanFull(),
                                TextInput::make('manual_progress_percentage')
                                    ->label('Overall construction progress %')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->visible(fn (Get $get): bool => $get('progress_calculation_mode') === ProgressCalculationMode::Manual->value)
                                    ->helperText('Saved value stays intact when switching calculation modes.')
                                    ->columnSpanFull(),
                                Repeater::make('work_items')
                                    ->label('Work items')
                                    ->schema([
                                        TextInput::make('id')
                                            ->hidden()
                                            ->dehydrated(fn (?string $state): bool => filled($state)),
                                        TextInput::make('name')
                                            ->label('Work item')
                                            ->required()
                                            ->maxLength(150),
                                        TextInput::make('progress_percentage')
                                            ->label('Progress %')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->required(),
                                        TextInput::make('weight_percentage')
                                            ->label('Weight %')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->required(fn (Get $get): bool => $get('../../progress_calculation_mode') === ProgressCalculationMode::Automatic->value)
                                            ->helperText('Required when Automatic is selected; all weights must total 100%.'),
                                        Textarea::make('remarks')
                                            ->label('Remarks')
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->helperText('Shown on the public construction progress page under this work item. Leave blank to show nothing.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Add work item')
                                    ->defaultItems(0)
                                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                    ->helperText('In Automatic mode every work item needs a weight, and the weights must total exactly 100%. Order shown is used on the public page.')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                        Tab::make('Media & Documents')
                            ->schema([
                                Section::make('Cover image')
                                    ->description('Upload a new public image or select one that already exists in the Media Library. An upload replaces the current cover.')
                                    ->schema([
                                        ProjectMediaPickerField::make('cover')
                                            ->label('Current cover')
                                            ->columnSpanFull(),
                                        FileUpload::make('cover_uploads')
                                            ->label('Upload cover image')
                                            ->image()
                                            ->acceptedFileTypes($imageTypes)
                                            ->maxSize($maxKilobytes)
                                            ->storeFiles(false)
                                            ->panelLayout('grid')
                                            ->imagePreviewHeight('160')
                                            ->helperText('Landscape, at least 1920 px wide (16:9 or wider). Shown full-width in the hero, cropped to fill — keep the subject centred. Also the project card photo (4:3) and the projects list hero. Max '.$maxSizeLabel.'.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(1),
                                Section::make('Feature photo')
                                    ->description('One full-width photo between Amenities and Construction progress on the public page. It only shows when both a photo and a caption are set — without a caption the section is hidden.')
                                    ->schema([
                                        ProjectMediaPickerField::make('beat')
                                            ->label('Feature photo')
                                            ->columnSpanFull(),
                                        FileUpload::make('beat_uploads')
                                            ->label('Upload feature photo')
                                            ->image()
                                            ->acceptedFileTypes($imageTypes)
                                            ->maxSize($maxKilobytes)
                                            ->storeFiles(false)
                                            ->panelLayout('grid')
                                            ->imagePreviewHeight('160')
                                            ->helperText('16:9, at least 1600 px wide. Shown full-width, cropped to 16:9. Only shows when a caption is set below. Max '.$maxSizeLabel.'.')
                                            ->columnSpanFull(),
                                        TextInput::make('beat_caption')
                                            ->label('Photo caption')
                                            ->maxLength(255)
                                            ->helperText('Required for the photo to show. Write what the photo shows, in one line.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(1),
                                Section::make('Gallery')
                                    ->description('Upload one or more images at once, or pick existing library images. New uploads are appended after the selected images.')
                                    ->schema([
                                        ProjectMediaPickerField::make('gallery')
                                            ->label('Gallery images')
                                            ->columnSpanFull(),
                                        FileUpload::make('gallery_uploads')
                                            ->label('Upload gallery images')
                                            ->image()
                                            ->multiple()
                                            ->reorderable()
                                            ->acceptedFileTypes($imageTypes)
                                            ->maxSize($maxKilobytes)
                                            ->storeFiles(false)
                                            ->panelLayout('grid')
                                            ->imagePreviewHeight('100')
                                            ->helperText('Landscape, at least 1200 px wide. Shown cropped — 4:3 on phones, about 16:9 on desktop. Keep the subject centred. Max '.$maxSizeLabel.' each.')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Floor plans')
                                    ->description('Upload floor-plan images or a PDF floor-plan book. Images appear in the project gallery; a PDF opens from the Floor Plans button on the page. Display order follows this form. This is the one place floor-plan files are uploaded — a unit type only chooses one of these plans to show in its panel.')
                                    ->schema([
                                        ProjectMediaPickerField::make('floor_plans')
                                            ->label('Floor plans')
                                            ->columnSpanFull(),
                                        FileUpload::make('floor_plan_uploads')
                                            ->label('Upload floor plans')
                                            ->multiple()
                                            ->reorderable()
                                            ->acceptedFileTypes([...$imageTypes, ...$documentTypes])
                                            ->maxSize($maxKilobytes)
                                            ->storeFiles(false)
                                            ->panelLayout('grid')
                                            ->helperText('Images: at least 1200 px on the long edge, shown fully (never cropped) in a 4:3 frame. PDFs open from the Floor Plans button. Max '.$maxSizeLabel.' each.')
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Brochures and documents')
                                    ->description('Upload public PDFs directly or choose existing library documents. Only public PDF files can be attached.')
                                    ->schema([
                                        ProjectMediaPickerField::make('brochures')
                                            ->label('Brochures')
                                            ->columnSpanFull(),
                                        FileUpload::make('brochure_uploads')
                                            ->label('Upload brochures')
                                            ->acceptedFileTypes($documentTypes)
                                            ->maxSize($maxKilobytes)
                                            ->multiple()
                                            ->storeFiles(false)
                                            ->helperText('PDF only. Max '.$maxSizeLabel.' each.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(1),
                            ]),
                        Tab::make('SEO & Publishing')
                            ->schema([
                                Section::make('Presentation')
                                    ->description('Optional featured flag and ordering for listings. The card pill follows the availability rows when any exist; the toggles below are the fallback when no rows exist.')
                                    ->schema([
                                        Placeholder::make('availability_mismatch_warning')
                                            ->hiddenLabel()
                                            ->content(fn (Get $get): ?HtmlString => self::availabilityWarning($get))
                                            ->visible(fn (Get $get): bool => self::availabilityWarning($get) !== null)
                                            ->columnSpanFull(),
                                        Toggle::make('is_featured')
                                            ->label('Featured project')
                                            ->helperText('Featured projects can lead the projects list hero. No badge is shown on the card.'),
                                        Toggle::make('is_for_sale')
                                            ->label('For sale')
                                            ->live()
                                            ->helperText('Show a “For sale” pill on the project card.'),
                                        Toggle::make('is_for_rent')
                                            ->label('For rent')
                                            ->live()
                                            ->helperText('Show a “For rent” pill on the project card. Both can be on — the card then shows one “For sale & rent” pill.'),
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
                                            ->maxLength(160)
                                            ->live(debounce: 400)
                                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                                $get('seo_description'),
                                                'Falls back to the short description. Recommended: up to 160 characters. Fill this in before launch — every published project needs its own description.',
                                            )),
                                        TextInput::make('canonical_url')
                                            ->label('Canonical URL')
                                            ->url()
                                            ->maxLength(255)
                                            ->helperText('Leave blank to use the project public URL.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                                Section::make('Publication')
                                    ->description('Drafts stay private. Scheduled projects go live automatically at the chosen time. Publishing makes the project visible on the site.')
                                    ->schema([
                                        Select::make('publication_status')
                                            ->label('Publication status')
                                            ->options(fn (?Project $record): array => self::publishOptions($record))
                                            ->disableOptionWhen(fn (string $value, ?Project $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                                            ->default(PublicationStatus::Draft->value)
                                            ->required()
                                            ->native(false)
                                            ->live()
                                            ->helperText(fn (): string => self::canPublish()
                                                ? 'Saving never publishes. Schedule it for later here, or publish from the Publish button at the top.'
                                                : 'You can save drafts. A user with publish permission must publish or schedule the project.'),
                                        DateTimePicker::make('scheduled_for')
                                            ->label('Publish at')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y, H:i')
                                            ->required(fn (Get $get): bool => $get('publication_status') === PublicationStatus::Scheduled->value)
                                            ->visible(fn (Get $get): bool => $get('publication_status') === PublicationStatus::Scheduled->value)
                                            ->helperText('Entered in '.config('publishing.timezone').' and must be in the future.'),
                                        Toggle::make('requires_review')
                                            ->label('Requires review')
                                            ->helperText('When on, this project must be submitted and approved by a reviewer before it can be published. When off, anyone with publish permission publishes it directly.')
                                            ->visible(fn (): bool => self::canApprove()),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ]);
    }

    /**
     * The publish checklist: the soft-required gates that publishing
     * checks, surfaced in the form before the Publish button stops the
     * admin with an error. It updates as the fields it reads are filled.
     */
    private static function publishChecklistSection(): Section
    {
        return Section::make('Before you publish')
            ->description('Publishing checks these four things. Fill them in now so the Publish button does not stop you later.')
            ->schema([
                Placeholder::make('publish_checklist')
                    ->hiddenLabel()
                    ->content(function (Get $get): HtmlString {
                        $categoryName = null;
                        $categoryId = $get('category_id');

                        if (filled($categoryId)) {
                            $categoryName = ProjectCategory::query()->whereKey($categoryId)->value('name');
                        }

                        $items = [
                            [
                                'label' => 'Short description',
                                'done' => filled($get('short_description')),
                                'note' => 'Required before a project can be published.',
                            ],
                            [
                                'label' => 'Cover image',
                                'done' => filled($get('cover')) || filled($get('cover_uploads')),
                                'note' => 'Without one, the hero is a flat navy slab.',
                            ],
                            [
                                'label' => 'Coordinates',
                                'done' => filled($get('latitude')) && filled($get('longitude')),
                                'note' => 'Both latitude and longitude, for the map.',
                            ],
                            [
                                'label' => 'Category',
                                'done' => filled($categoryName) && $categoryName !== 'Other',
                                'note' => $categoryName === 'Other'
                                    ? 'Category is “Other” — check it is the right one.'
                                    : 'A real category, not “Other”.',
                            ],
                        ];

                        $rows = '';

                        foreach ($items as $item) {
                            $rows .= '<li class="flex items-baseline gap-2 py-1"><span aria-hidden="true" style="color:'.($item['done'] ? '#236447' : '#b45309').'; font-weight: 700;">'.($item['done'] ? '✓' : '○').'</span><span><span class="font-medium">'.$item['label'].'</span> <span>— '.($item['done'] ? 'Done' : 'Still missing').'. '.$item['note'].'</span></span></li>';
                        }

                        return new HtmlString('<ul class="text-sm">'.$rows.'</ul>');
                    })
                    ->columnSpanFull(),
            ])
            ->columnSpanFull();
    }

    /**
     * The availability contradiction warning for the Presentation
     * section, or null when the rows and the toggles agree.
     */
    private static function availabilityWarning(Get $get): ?HtmlString
    {
        $message = ProjectAvailability::contradiction(
            $get('availability'),
            (bool) $get('is_for_sale'),
            (bool) $get('is_for_rent'),
        );

        if ($message === null) {
            return null;
        }

        return new HtmlString('<p class="text-sm" style="color:#b45309;"><strong>Availability mismatch:</strong> '.e($message).'</p>');
    }

    /**
     * Labels offered for grouped-specification items. The label is a
     * select, never free text, so a typo can no longer silently drop an
     * At a Glance row; "Custom…" reveals a text input for anything else.
     * Unit size and Road size are not offered here — they have their own
     * fields in Project facts.
     *
     * @return array<string, string>
     */
    private static function specLabelOptions(): array
    {
        return [
            'Structural engineer' => 'Structural engineer',
            'Lift count' => 'Lift count',
            'Generator capacity' => 'Generator capacity',
            'Gas supply' => 'Gas supply',
            'Water supply' => 'Water supply',
            'Electricity supply' => 'Electricity supply',
            'Fire safety' => 'Fire safety',
            'Security' => 'Security',
            'custom' => 'Custom…',
        ];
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
     * Active amenities, plus any currently assigned inactive ones so they can
     * be reviewed and removed without silently disappearing from the form.
     *
     * @return array<int, string>
     */
    private static function amenityOptions(?Project $record): array
    {
        $options = Amenity::query()
            ->active()
            ->ordered()
            ->pluck('name', 'id')
            ->all();

        if ($record?->exists) {
            $assignedInactive = $record->amenities()
                ->where('amenities.is_active', false)
                ->ordered()
                ->pluck('amenities.name', 'amenities.id')
                ->all();

            $options += $assignedInactive;
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    /**
     * Saving never publishes: Draft and Scheduled are the only choosable
     * statuses, and publishing happens through the Publish action in the
     * header. The current status is always shown (disabled when it cannot
     * be chosen), so the field never renders with nothing selected.
     *
     * @return array<string, string>
     */
    private static function publishOptions(?Project $record = null): array
    {
        $options = [
            PublicationStatus::Draft->value => PublicationStatus::Draft->label(),
            PublicationStatus::Scheduled->value => PublicationStatus::Scheduled->label(),
        ];

        if (! self::canPublish()) {
            $options = [PublicationStatus::Draft->value => PublicationStatus::Draft->label()];
        }

        if ($record !== null && ! array_key_exists($record->publication_status->value, $options)) {
            $options = [$record->publication_status->value => $record->publication_status->label()] + $options;
        }

        // A Changed record is live: the form may still hold "Published"
        // from before the save that flipped it to Changed. Published must
        // stay a valid option, or the next save (Publish changes saves
        // first) fails validation on the stale value.
        if ($record !== null && $record->publication_status === PublicationStatus::Changed && ! array_key_exists(PublicationStatus::Published->value, $options)) {
            $options[PublicationStatus::Published->value] = PublicationStatus::Published->label();
        }

        return $options;
    }

    /**
     * The statuses the editor is actually allowed to pick. The current
     * status is always allowed: Filament rejects a form whose saved value
     * is a disabled option, so a live record must be able to save while
     * its status still reads Published or Changed. A Changed record's
     * form may still hold "Published" from before the save that flipped
     * it to Changed — Published must stay enabled, or the next save fails
     * validation on the stale value. Selecting Published for a Changed
     * record just keeps it Changed: saving never publishes.
     *
     * @return array<int, string>
     */
    private static function allowedStatuses(?Project $record = null): array
    {
        if (self::canPublish()) {
            $allowed = [PublicationStatus::Draft->value, PublicationStatus::Scheduled->value];
        } else {
            $allowed = [PublicationStatus::Draft->value];
        }

        if ($record !== null && ! in_array($record->publication_status->value, $allowed, true)) {
            $allowed[] = $record->publication_status->value;
        }

        if ($record !== null && $record->publication_status === PublicationStatus::Changed && ! in_array(PublicationStatus::Published->value, $allowed, true)) {
            $allowed[] = PublicationStatus::Published->value;
        }

        return $allowed;
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PROJECTS_PUBLISH);
    }

    private static function canApprove(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PROJECTS_APPROVE);
    }

    private static function characterGuidance(mixed $value, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.' characters)';
    }
}
