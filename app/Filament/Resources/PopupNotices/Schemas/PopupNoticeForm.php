<?php

namespace App\Filament\Resources\PopupNotices\Schemas;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Media;
use App\Models\PopupNotice;
use App\Models\User;
use App\Rules\ValidPublicImage;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Exists;

class PopupNoticeForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        $maxBytes = (int) config('media.max_file_size', 50 * 1024 * 1024);
        $maxKilobytes = (int) ceil($maxBytes / 1024);
        $maxSizeLabel = number_format($maxBytes / 1024 / 1024, 1).' MB';

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Notice')
                    ->description('What the popup says and where it appears. This is the popup notice — not the in-flow notice strip on the homepage, which is a different block.')
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->maxLength(200)
                            ->helperText('The heading shown at the top of the popup. Leave empty for an image-only popup — the image is the whole message.'),
                        TextInput::make('label')
                            ->label('Label')
                            ->maxLength(100)
                            ->helperText('The small line above the title — e.g. Offer, New launch, Notice. Leave empty for no label.'),
                        Select::make('content_type')
                            ->label('Content type')
                            ->options(PopupNoticeContentType::options())
                            ->required()
                            ->native(false)
                            ->live()
                            ->default(PopupNoticeContentType::Text->value)
                            ->helperText('One kind of content per notice: text, an image, or a PDF.'),
                        Select::make('show_on')
                            ->label('Show on')
                            ->options(PopupNoticeShowOn::options())
                            ->required()
                            ->native(false)
                            ->default(PopupNoticeShowOn::Homepage->value)
                            ->helperText('Homepage only is the usual choice. All pages shows the same notice on every public page.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Only an active notice can appear. Switch it off to hide the popup without unpublishing it.'),
                    ])
                    ->columns(2),
                Section::make('Content')
                    ->description('The content visitors see in the popup. It must be the board-approved wording from the Company Secretary — never write it from memory.')
                    ->schema([
                        RichEditor::make('body')
                            ->label('Notice text')
                            ->fileAttachments(false)
                            ->helperText('The text visitors read in the popup. Keep it to the board-approved wording — facts and dates must be verified before publication.')
                            ->visible(fn (Get $get, ?PopupNotice $record): bool => self::typeIs($get, $record, PopupNoticeContentType::Text))
                            ->columnSpanFull(),
                        MediaPickerField::make('image_media_id')
                            ->label('Image')
                            ->helperText('Shown full-width in the popup, never cropped. A document image (a notice page) should be about 1200 px wide — the popup card is about 960 px wide for images. A photo should be at least 1440 px wide to stay sharp on high-density screens.')
                            ->rule(new ValidPublicImage)
                            ->visible(fn (Get $get, ?PopupNotice $record): bool => self::typeIs($get, $record, PopupNoticeContentType::Image))
                            ->columnSpanFull(),
                        FileUpload::make('pdf_upload')
                            ->label('Upload a PDF')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->helperText('PDF only, max '.$maxSizeLabel.'. The file is stored in the Media Library as a public document when you save. Uploading here replaces the library choice below.')
                            ->visible(fn (Get $get, ?PopupNotice $record): bool => self::typeIs($get, $record, PopupNoticeContentType::Pdf) && Auth::user() instanceof User && Auth::user()->can(Permissions::MEDIA_UPLOAD))
                            ->columnSpanFull(),
                        Select::make('pdf_media_id')
                            ->label('Or choose a PDF from the Media Library')
                            ->relationship(
                                name: 'pdfFile',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Media $record): string => self::pdfOptionLabel($record))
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
                            ->helperText('Only public PDF documents from the Media Library are available. A private document cannot be attached here — mark it public in the Media Library first.')
                            ->visible(fn (Get $get, ?PopupNotice $record): bool => self::typeIs($get, $record, PopupNoticeContentType::Pdf)),
                        Placeholder::make('selected_pdf_details')
                            ->label('Selected PDF')
                            ->content(function (Get $get): HtmlString|string {
                                $mediaId = $get('pdf_media_id');

                                if (blank($mediaId)) {
                                    return 'No PDF selected yet. A PDF notice cannot be published without one — attach one above or from the library.';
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
                            ->visible(fn (Get $get, ?PopupNotice $record): bool => self::typeIs($get, $record, PopupNoticeContentType::Pdf))
                            ->columnSpanFull(),
                        TextInput::make('link_label')
                            ->label('Button label')
                            ->maxLength(100)
                            ->placeholder('e.g. Read the full notice')
                            ->helperText('Optional. A button under the content — label and address go together: a button with no address is never shown.'),
                        TextInput::make('link_url')
                            ->label('Button address')
                            ->maxLength(500)
                            ->url()
                            ->placeholder('https://…')
                            ->helperText('The page the button opens, in a new tab.'),
                    ])
                    ->columns(2),
                Section::make('Display window')
                    ->description('When the popup may appear. Both dates are optional — leave both empty to show the notice until it is switched off or unpublished.')
                    ->schema([
                        DatePicker::make('starts_at')
                            ->label('Show from')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->helperText('The first day the popup may appear. Leave empty to show it immediately.'),
                        DatePicker::make('ends_at')
                            ->label('Show until')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->helperText('The last day the popup may appear. Leave empty and it never expires on its own.'),
                    ])
                    ->columns(2),
                Section::make('Publication')
                    ->description('Drafts and unpublished notices never appear on the public site. A notice needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (?PopupNotice $record): array => self::publishOptions($record))
                            ->disableOptionWhen(fn (string $value, ?PopupNotice $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Saving never publishes. Schedule it for later here, or use the Publish button at the top when the notice is ready — publishing records your approval.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the notice after approval.'),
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

    private static function typeIs(Get $get, ?PopupNotice $record, PopupNoticeContentType $type): bool
    {
        $value = $get('content_type') ?? $record?->content_type?->value;

        return $value === $type->value;
    }

    /**
     * What the PDF picker shows for one public PDF: the title an editor
     * recognises, plus the file facts that tell it apart from another
     * document with a similar title — size and upload date.
     */
    public static function pdfOptionLabel(Media $media): string
    {
        return $media->title
            .' · '.strtoupper((string) $media->extension)
            .' · '.$media->formattedSize()
            .' · '.$media->created_at->format('d M Y');
    }

    /**
     * Saving never publishes: Draft and Scheduled are the only choosable
     * statuses, and publishing happens through the Publish action in the
     * header. The current status is always shown (disabled when it cannot
     * be chosen), so the field never renders with nothing selected.
     *
     * @return array<string, string>
     */
    private static function publishOptions(?PopupNotice $record = null): array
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
    private static function allowedStatuses(?PopupNotice $record = null): array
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

        return $actor instanceof User && $actor->can(Permissions::POPUP_NOTICES_PUBLISH);
    }
}
