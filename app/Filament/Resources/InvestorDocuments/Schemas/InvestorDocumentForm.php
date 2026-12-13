<?php

namespace App\Filament\Resources\InvestorDocuments\Schemas;

use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Exists;

class InvestorDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        $maxBytes = (int) config('media.max_file_size', 50 * 1024 * 1024);
        $maxKilobytes = (int) ceil($maxBytes / 1024);
        $maxSizeLabel = number_format($maxBytes / 1024 / 1024, 1).' MB';

        $typeSelect = Select::make('type_id')
            ->label('Document type')
            ->options(fn (?InvestorDocument $record): array => self::typeOptions($record))
            ->required()
            ->native(false)
            ->live()
            ->helperText('Types are managed under Investors & Governance → Document Types. Governance types list under Governance, Investors types under Investors — check the label before choosing.')
            ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                $type = blank($state) ? null : InvestorDocumentType::query()->find((int) $state);

                if ($type === null) {
                    return;
                }

                // The period is derived from the type, never typed freehand:
                // annual reports are always "Annual", quarterly statements
                // keep their quarter, everything else has no period.
                if ($type->hub === InvestorDocumentType::HUB_ANNUAL_REPORTS) {
                    $set('period_type', InvestorDocument::PERIOD_ANNUAL);
                } elseif (! $type->isQuarterly()) {
                    $set('period_type', null);
                }
            });

        if (Auth::user() instanceof User && Auth::user()->can(Permissions::INVESTOR_DOCUMENT_TYPES_CREATE)) {
            $typeSelect
                ->createOptionForm([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                            if (blank($get('slug')) && filled($state)) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: InvestorDocumentType::class)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->helperText('Lowercase letters, numbers and single hyphens.'),
                    Select::make('scope')
                        ->label('Area')
                        ->options(InvestorDocumentType::scopeOptions())
                        ->default(InvestorDocumentType::SCOPE_INVESTORS)
                        ->required()
                        ->native(false),
                    Select::make('hub')
                        ->label('Public page')
                        ->options(InvestorDocumentType::hubOptions())
                        ->nullable()
                        ->native(false)
                        ->helperText('Leave blank and the type’s documents are filed in the admin only.'),
                    Textarea::make('description')
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->createOptionUsing(fn (array $data): int => InvestorDocumentType::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'scope' => $data['scope'] ?? InvestorDocumentType::SCOPE_INVESTORS,
                    'hub' => $data['hub'] ?? null,
                    'sort_order' => 0,
                    'is_active' => true,
                ])->getKey());
        }

        return $schema
            ->components([
                Section::make('What is this document?')
                    ->description('The title, type and fiscal year visitors see on the Investors and Governance pages. Use the verified document title. A fiscal year is always a range, never a single year.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(200)
                            ->autofocus()
                            ->live(debounce: 500),
                        $typeSelect,
                        Select::make('fiscal_year_start')
                            ->label('Fiscal year (start year)')
                            ->options(self::fiscalYearOptions())
                            ->default(fn (): int => self::currentFiscalYearStart())
                            ->nullable()
                            ->native(false)
                            ->searchable()
                            ->live()
                            ->helperText('Defaults to the current fiscal year (July–June). Pick the start year — the end year is always start + 1.'),
                        Placeholder::make('fiscal_year_preview')
                            ->label('Fiscal year')
                            ->content(function (Get $get): string {
                                $start = $get('fiscal_year_start');

                                if (blank($start) || ! is_numeric($start)) {
                                    return 'Choose a start year above.';
                                }

                                $start = (int) $start;

                                return 'Fiscal year: '.$start.'–'.($start + 1);
                            }),
                        Select::make('period_type')
                            ->label('Quarter')
                            ->options([
                                InvestorDocument::PERIOD_Q1 => 'Q1',
                                InvestorDocument::PERIOD_Q2 => 'Q2',
                                InvestorDocument::PERIOD_Q3 => 'Q3',
                                InvestorDocument::PERIOD_Q4 => 'Q4',
                                InvestorDocument::PERIOD_HALF_YEAR => 'Half-year',
                            ])
                            ->nullable()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::selectedTypeIsQuarterly($get))
                            ->helperText('Which quarter does this statement cover?'),
                        Placeholder::make('period_auto_note')
                            ->label('Period')
                            ->content('Period: Annual — set automatically for this type.')
                            ->visible(fn (Get $get): bool => self::selectedTypeHub($get) === InvestorDocumentType::HUB_ANNUAL_REPORTS),
                        DatePicker::make('document_date')
                            ->label('Document date')
                            ->default(now())
                            ->nullable()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->helperText('The date on the document itself — old documents keep their original date.'),
                        Textarea::make('summary')
                            ->label('Summary')
                            ->rows(3)
                            ->maxLength(300)
                            ->helperText('One sentence, shown under the title on the meeting, dividend and shareholding pages. Leave blank rather than typing filler.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Meeting')
                    ->description('The meeting this record is about. These fields only appear for Annual General Meetings — other document types never see them.')
                    ->schema([
                        TextInput::make('meeting_no')
                            ->label('Meeting No.')
                            ->maxLength(100)
                            ->required(fn (Get $get): bool => self::selectedTypeHub($get) === InvestorDocumentType::HUB_AGM)
                            ->helperText('The meeting number as printed on the notice — for example, 25th AGM.'),
                        DatePicker::make('meeting_date')
                            ->label('Meeting Date')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(fn (Get $get): bool => self::selectedTypeHub($get) === InvestorDocumentType::HUB_AGM)
                            ->helperText('The date the meeting was (or will be) held. Shown on the public table — not the upload date.'),
                        TextInput::make('login_process_url')
                            ->label('Log In Process')
                            ->url()
                            ->maxLength(2048)
                            ->helperText('Link for joining the meeting online. Leave blank for past meetings or when there is no online login.'),
                        FileUpload::make('notice_upload')
                            ->label('Upload the notice (PDF)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->helperText('PDF only, max '.$maxSizeLabel.'. The file is stored in the Media Library as a public document when you save. Uploading here replaces the library choice below.')
                            ->visible(fn (): bool => Auth::user() instanceof User && Auth::user()->can(Permissions::MEDIA_UPLOAD))
                            ->columnSpanFull(),
                        Select::make('notice_media_id')
                            ->label('Or choose the notice from the Media Library')
                            ->relationship(
                                name: 'noticeFile',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Media $record): string => self::fileOptionLabel($record))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->exists(
                                table: 'media',
                                column: 'id',
                                modifyRuleUsing: fn (Exists $rule): Exists => $rule
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                                    ->whereNull('deleted_at'),
                            )
                            ->helperText('Only public PDF documents from the Media Library are available. A private document cannot be attached here — mark it public in the Media Library first.'),
                    ])
                    ->columns(2)
                    ->visible(fn (Get $get): bool => self::selectedTypeHub($get) === InvestorDocumentType::HUB_AGM),
                Section::make('File')
                    ->description('The file visitors download and preview. Upload a PDF here, or choose one already in the Media Library.')
                    ->schema([
                        FileUpload::make('file_upload')
                            ->label('Upload a PDF')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->helperText('PDF only, max '.$maxSizeLabel.'. The file is stored in the Media Library as a public document when you save. Uploading here replaces the library choice below.')
                            ->visible(fn (): bool => Auth::user() instanceof User && Auth::user()->can(Permissions::MEDIA_UPLOAD))
                            ->columnSpanFull(),
                        Select::make('media_id')
                            ->label('Or choose from the Media Library')
                            ->relationship(
                                name: 'file',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Media $record): string => self::fileOptionLabel($record))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->live()
                            ->exists(
                                table: 'media',
                                column: 'id',
                                modifyRuleUsing: fn (Exists $rule): Exists => $rule
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                                    ->whereNull('deleted_at'),
                            )
                            ->helperText('Only public PDF documents from the Media Library are available. A private document cannot be attached here — mark it public in the Media Library first.'),
                        Placeholder::make('selected_file_details')
                            ->label('Selected file')
                            ->content(function (Get $get): HtmlString|string {
                                $mediaId = $get('media_id');

                                if (blank($mediaId)) {
                                    return 'No file selected yet. A document cannot be published without a PDF — attach one above or from the library.';
                                }

                                $media = Media::query()->find((int) $mediaId);

                                if ($media === null) {
                                    return 'The selected file could not be found.';
                                }

                                $url = app(MediaUrlResolver::class)->absoluteUrl($media);
                                $name = e($media->original_name ?: $media->title);
                                $meta = e(strtoupper((string) $media->extension).' · '.$media->formattedSize().' · Uploaded '.$media->created_at->format('d M Y'));

                                return new HtmlString(
                                    $name.'<br><span>'.$meta.'</span><br>'
                                    .'<a href="'.e($url).'" target="_blank" rel="noopener">Preview</a>'
                                    .' · <a href="'.e($url).'" target="_blank" rel="noopener" download>Download</a>',
                                );
                            })
                            ->columnSpanFull(),
                    ]),
                Section::make('Details')
                    ->description('Who can open this document.')
                    ->schema([
                        Toggle::make('is_gated')
                            ->label('Sign-in required to download')
                            ->helperText('When on, only signed-in users can download or preview this document. Leave off for public documents.')
                            ->default(false),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished documents never appear on the public site. A document needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (?InvestorDocument $record): array => self::publishOptions($record))
                            ->disableOptionWhen(fn (string $value, ?InvestorDocument $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Saving never publishes. Schedule it for later here, or use the Publish button at the top when the document is ready — publishing records your approval.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the document after approval.'),
                        DateTimePicker::make('scheduled_for')
                            ->label('Publish at')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('d M Y, H:i')
                            ->required(fn (Get $get): bool => $get('publication_status') === PublicationStatus::Scheduled->value)
                            ->visible(fn (Get $get): bool => $get('publication_status') === PublicationStatus::Scheduled->value)
                            ->helperText('Entered in '.config('publishing.timezone').' and must be in the future.'),
                        Placeholder::make('publishing_timing')
                            ->label('Timing')
                            ->content(function () use ($record): string {
                                if (! $record instanceof InvestorDocument || $record->published_at === null) {
                                    return '—';
                                }

                                $at = $record->published_at->copy()
                                    ->setTimezone(config('publishing.timezone'))
                                    ->format('d M Y, H:i');

                                if ($record->isScheduled()) {
                                    return 'Publishes '.$at.' (Dhaka)';
                                }

                                if ($record->isChanged()) {
                                    return 'Live since '.$at.' (Dhaka) — edits pending, press Publish changes';
                                }

                                return 'Published '.$at.' (Dhaka)';
                            })
                            ->visible(fn (): bool => $record instanceof InvestorDocument
                                && ($record->isPublished() || $record->isScheduled() || $record->isChanged())),
                        Placeholder::make('publish_checklist')
                            ->label('Ready to publish')
                            ->content(function (Get $get) use ($record): HtmlString {
                                $checks = [
                                    ['Title filled in', filled($get('title'))],
                                    ['Document type chosen', filled($get('type_id'))],
                                    ['Fiscal year set (a range, not a single year)', filled($get('fiscal_year_start'))],
                                    ['PDF file attached', filled($get('media_id')) || filled($get('file_upload'))],
                                    ['Approved', $record instanceof InvestorDocument && $record->isApproved()],
                                ];

                                $items = collect($checks)->map(fn (array $check): string => $check[1]
                                    ? '<li>✓ '.$check[0].'</li>'
                                    : '<li>○ '.$check[0].'</li>')->implode('');

                                return new HtmlString('<ul style="margin:0;padding-left:1.25rem;">'.$items.'</ul>');
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * What the file picker shows for one library document: the name an
     * editor recognises, plus the file facts that tell it apart from
     * another upload with the same title — type, size and upload date.
     */
    public static function fileOptionLabel(Media $media): string
    {
        return ($media->title ?: $media->original_name)
            .' · '.strtoupper((string) $media->extension)
            .' · '.$media->formattedSize()
            .' · '.$media->created_at->format('d M Y');
    }

    /**
     * Type options grouped by area. Active types only — except the
     * record's own type, which stays selectable while it is being
     * re-filed even after deactivation.
     *
     * @return array<string, array<int|string, string>>
     */
    public static function typeOptions(?InvestorDocument $record = null): array
    {
        $types = InvestorDocumentType::query()->active()->ordered()->get();

        if ($record?->type_id !== null && ! $types->contains('id', $record->type_id)) {
            $own = InvestorDocumentType::query()->find($record->type_id);

            if ($own !== null) {
                $types->push($own);
            }
        }

        $grouped = [];

        foreach ($types as $type) {
            $group = match ($type->scope) {
                InvestorDocumentType::SCOPE_GOVERNANCE => 'Governance',
                InvestorDocumentType::SCOPE_BOTH => 'Investors & Governance',
                default => 'Investors',
            };

            $grouped[$group][$type->getKey()] = $type->name.($type->is_active ? '' : ' (inactive)');
        }

        return $grouped;
    }

    /**
     * The fiscal year a document created today belongs to. A fiscal
     * year runs July–June, so a December document is FY 2026–27 (start
     * 2026) while a June document is FY 2025–26 (start 2025). This is
     * only the starting suggestion: the editor can pick any year.
     */
    public static function currentFiscalYearStart(): int
    {
        $now = now();

        return $now->month >= 7 ? $now->year : $now->year - 1;
    }

    /**
     * @return array<int, string>
     */
    public static function fiscalYearOptions(): array
    {
        $options = [];
        $current = (int) date('Y');

        for ($year = $current + 1; $year >= 1990; $year--) {
            $options[$year] = $year.'–'.($year + 1);
        }

        return $options;
    }

    private static function selectedType(Get $get): ?InvestorDocumentType
    {
        $typeId = $get('type_id');

        if (blank($typeId) || ! is_numeric($typeId)) {
            return null;
        }

        return InvestorDocumentType::query()->find((int) $typeId);
    }

    private static function selectedTypeIsQuarterly(Get $get): bool
    {
        return self::selectedType($get)?->isQuarterly() ?? false;
    }

    private static function selectedTypeHub(Get $get): ?string
    {
        return self::selectedType($get)?->hub;
    }

    /**
     * Saving never publishes: Draft and Scheduled are the only choosable
     * statuses, and publishing happens through the Publish action in the
     * header. The current status is always shown (disabled when it cannot
     * be chosen), so the field never renders with nothing selected.
     *
     * @return array<string, string>
     */
    private static function publishOptions(?InvestorDocument $record = null): array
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

        return $options;
    }

    /**
     * The statuses the editor is actually allowed to pick. The current
     * status is always allowed: Filament rejects a form whose saved value
     * is a disabled option, so a live record must be able to save while
     * its status still reads Published or Changed.
     *
     * @return array<int, string>
     */
    private static function allowedStatuses(?InvestorDocument $record = null): array
    {
        if (self::canPublish()) {
            $allowed = [PublicationStatus::Draft->value, PublicationStatus::Scheduled->value];
        } else {
            $allowed = [PublicationStatus::Draft->value];
        }

        if ($record !== null && ! in_array($record->publication_status->value, $allowed, true)) {
            $allowed[] = $record->publication_status->value;
        }

        return $allowed;
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH);
    }
}

