<?php

namespace App\Filament\Pages\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Models\CompanyProfile;
use App\Models\Media;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewStatusResolver;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Exists;

class CompanyProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Opening')
                    ->description('The fixed `/company` template opens with this heading and introduction.')
                    ->schema([
                        TextInput::make('eyebrow')
                            ->maxLength(120)
                            ->helperText('Optional small label above the heading.'),
                        TextInput::make('heading')
                            ->required()
                            ->maxLength(180)
                            ->live(onBlur: true),
                        Textarea::make('intro')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('A short, verified introduction. This is the page lede and the SEO fallback.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('About the company')
                    ->description('Formatted body copy. Images can be embedded from the Media Library; only public images are allowed.')
                    ->schema([
                        RichEditor::make('about')
                            ->fileAttachments(false)
                            ->plugins([MediaImagePlugin::make()])
                            ->columnSpanFull(),
                    ]),
                Section::make('History')
                    ->description('Use verified milestones only. Empty rows are ignored.')
                    ->schema([
                        Textarea::make('history_intro')
                            ->label('History introduction')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Repeater::make('milestones')
                            ->label('Milestones')
                            ->schema([
                                TextInput::make('year')
                                    ->required()
                                    ->maxLength(20)
                                    ->placeholder('1991'),
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(180),
                                Textarea::make('description')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(0)
                            ->addActionLabel('Add milestone')
                            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null)
                                ? trim(($state['year'] ?? '').' — '.$state['title'])
                                : null)
                            ->columnSpanFull(),
                    ]),
                Section::make('Mission and vision')
                    ->schema([
                        Textarea::make('mission')
                            ->rows(4)
                            ->maxLength(2000),
                        Textarea::make('vision')
                            ->rows(4)
                            ->maxLength(2000),
                    ])
                    ->columns(2),
                Section::make('Values')
                    ->description('Short principle statements shown as an editorial grid.')
                    ->schema([
                        Repeater::make('values')
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(120),
                                Textarea::make('description')
                                    ->rows(2)
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ])
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(0)
                            ->addActionLabel('Add value')
                            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? $state['title'] : null)
                            ->columnSpanFull(),
                    ]),
                Section::make('Verified facts')
                    ->description('Only filled facts render. Do not enter estimates, projections or unverified claims.')
                    ->schema([
                        DatePicker::make('founded_on')
                            ->label('Incorporation date')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        TextInput::make('commercial_operations_year')
                            ->label('Commercial operations from (year)')
                            ->numeric()
                            ->integer()
                            ->minValue(1900)
                            ->maxValue(2100),
                        DatePicker::make('public_company_since')
                            ->label('Public limited company since')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        TextInput::make('head_office')
                            ->label('Head office')
                            ->maxLength(255),
                        Textarea::make('registered_address')
                            ->label('Registered address')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Leadership')
                    ->description('People are managed as structured records so their publication, order and review history stay consistent.')
                    ->schema([
                        Placeholder::make('leadership_help')
                            ->hiddenLabel()
                            ->content('Use Content → Leadership to add, order and publish board and executive records. Published people appear on this page and on the leadership index.'),
                    ]),
                Section::make('SEO and social preview')
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Meta title')
                            ->maxLength(60)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('meta_title'),
                                60,
                                'Falls back to the heading. Recommended: up to 60 characters.',
                            )),
                        TextInput::make('meta_description')
                            ->label('Meta description')
                            ->maxLength(320)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('meta_description'),
                                160,
                                'Falls back to the introduction. Recommended: up to 160 characters.',
                            )),
                        TextInput::make('canonical_url')
                            ->label('Canonical URL')
                            ->url()
                            ->maxLength(2048)
                            ->helperText('Leave blank to use /company.')
                            ->columnSpanFull(),
                        self::mediaSelect('og_image_media_id', 'Social preview image')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Publication')
                    ->description('Drafts are private. Publishing makes the profile available at /company and requires an approved revision.')
                    ->schema([
                        Placeholder::make('publication_governance')
                            ->hiddenLabel()
                            ->content(fn (): string => self::publicationGovernanceHint())
                            ->columnSpanFull(),
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publish only after a different reviewer has approved the exact saved revision.'
                                : 'You can save drafts. Submit the saved revision for review; a user with publish permission must approve and publish it.'),
                    ]),
            ]);
    }

    private static function mediaSelect(string $name, string $label): Select
    {
        return Select::make($name)
            ->label($label)
            ->relationship(
                name: 'ogImage',
                titleAttribute: 'title',
                modifyQueryUsing: fn (Builder $query): Builder => $query
                    ->where('category', Media::CATEGORY_IMAGE)
                    ->where('visibility', Media::VISIBILITY_PUBLIC),
            )
            ->getOptionLabelFromRecordUsing(fn (Media $record): string => $record->title ?: $record->original_name)
            ->searchable()
            ->preload()
            ->native(false)
            ->nullable()
            ->exists(
                table: 'media',
                column: 'id',
                modifyRuleUsing: fn (Exists $rule): Exists => $rule
                    ->where('category', Media::CATEGORY_IMAGE)
                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                    ->whereNull('deleted_at'),
            )
            ->helperText('Public images only.');
    }

    /**
     * @return array<string, string>
     */
    private static function publishOptions(): array
    {
        if (self::canPublish()) {
            return [
                PublicationStatus::Draft->value => PublicationStatus::Draft->label(),
                PublicationStatus::Published->value => PublicationStatus::Published->label(),
            ];
        }

        return [PublicationStatus::Draft->value => PublicationStatus::Draft->label()];
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::COMPANY_PROFILE_PUBLISH);
    }

    /**
     * Summarize the persisted record's publication eligibility. The form
     * state may already contain unsaved edits, so this deliberately speaks
     * about the saved revision that any decision applies to.
     */
    private static function publicationGovernanceHint(): string
    {
        $profile = CompanyProfile::query()->first();

        if ($profile === null) {
            return 'A new profile must be saved as a draft, submitted for review, and approved by a different reviewer before it can be published.';
        }

        if (app(ReviewIntegrity::class)->publicationAllowed($profile)) {
            return 'The saved content has an exact, current approval and is eligible for publication.';
        }

        $status = app(ReviewStatusResolver::class)->forRecord($profile);

        return 'The saved content is not approved ('.strtolower($status['label']).'). Submit this exact revision for review from History & review; publication stays blocked until a different reviewer approves it.';
    }

    private static function characterGuidance(mixed $value, int $recommended, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.' characters)';
    }
}
