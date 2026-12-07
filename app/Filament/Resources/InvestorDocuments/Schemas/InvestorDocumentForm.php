<?php

namespace App\Filament\Resources\InvestorDocuments\Schemas;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Exists;

class InvestorDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Document')
                    ->description('The title and category visitors see on the Investors and Governance pages. Use the verified document title.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(200)
                            ->autofocus(),
                        Select::make('category')
                            ->label('Category')
                            ->options(InvestorDocumentCategory::options())
                            ->required()
                            ->native(false)
                            ->helperText('The category decides which Investors or Governance page lists this document.'),
                        TextInput::make('year')
                            ->label('Year')
                            ->numeric()
                            ->integer()
                            ->minValue(1990)
                            ->maxValue(2100)
                            ->nullable()
                            ->helperText('The financial or reporting year, for example 2024. Leave blank if it does not apply.'),
                        TextInput::make('period_label')
                            ->label('Period')
                            ->maxLength(100)
                            ->nullable()
                            ->helperText('Optional. For example “Q3”, “Half-year” or “FY 2023-24”.'),
                        Textarea::make('summary')
                            ->label('Summary')
                            ->rows(4)
                            ->maxLength(2000)
                            ->helperText('Optional. One or two sentences shown under the title on the public page.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('File')
                    ->description('The file visitors download. Upload it in the Media Library first, then choose it here.')
                    ->schema([
                        Select::make('media_id')
                            ->label('Document file')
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
                            ->exists(
                                table: 'media',
                                column: 'id',
                                modifyRuleUsing: fn (Exists $rule): Exists => $rule
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                                    ->whereNull('deleted_at'),
                            )
                            ->helperText('Only public documents from the Media Library are available. A private document cannot be attached here — mark it public in the Media Library first.'),
                        Placeholder::make('selected_file_details')
                            ->label('Selected file')
                            ->content(function (Get $get): HtmlString|string {
                                $mediaId = $get('media_id');

                                if (blank($mediaId)) {
                                    return 'No file selected yet.';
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
                        Toggle::make('is_gated')
                            ->label('Sign-in required to download')
                            ->helperText('When on, only signed-in users can download this document. Leave off for public documents.')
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
