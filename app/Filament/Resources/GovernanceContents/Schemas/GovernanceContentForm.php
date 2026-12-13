<?php

namespace App\Filament\Resources\GovernanceContents\Schemas;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\User;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class GovernanceContentForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Page')
                    ->description('Which public governance page this content is for. Each page has exactly one record.')
                    ->schema([
                        Select::make('page')
                            ->label('Governance page')
                            ->options(GovernanceContentPage::options())
                            ->required()
                            ->native(false)
                            ->live()
                            ->disabled(fn (?GovernanceContent $record): bool => $record !== null)
                            ->helperText('The page never changes after creation. To write the other page, edit its own record.'),
                    ]),
                Section::make('Content')
                    ->description('The text visitors read on the page. It must be the board-approved text from the Company Secretary — never write it from memory.')
                    ->schema([
                        RichEditor::make('statement')
                            ->label('Statement')
                            ->fileAttachments(false)
                            ->helperText('The statement at the top of the page. Keep it to the verified text — facts and commitments must be board-approved before publication.')
                            ->columnSpanFull(),
                        Repeater::make('topics')
                            ->label('Topics')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Topic')
                                    ->required()
                                    ->maxLength(150)
                                    ->placeholder('e.g. Conflict of Interest'),
                                Textarea::make('summary')
                                    ->label('Summary')
                                    ->rows(2)
                                    ->maxLength(300)
                                    ->placeholder('One line on what this topic covers.'),
                            ])
                            ->columns(2)
                            ->reorderable()
                            ->maxItems(20)
                            ->addActionLabel('Add topic')
                            ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? (string) $state['title'] : 'Topic')
                            ->visible(fn (Get $get, ?GovernanceContent $record): bool => self::pageIs($get, $record, GovernanceContentPage::CodeOfConduct))
                            ->helperText('The topics listed on the Code of Conduct page, in the order visitors see them. Add only the topics in the board-approved code.')
                            ->columnSpanFull(),
                        RichEditor::make('framework_text')
                            ->label('Governance framework')
                            ->fileAttachments(false)
                            ->helperText('The framework the company follows — the BSEC code, the Companies Act and the listing regulations, in the Company Secretary’s words.')
                            ->visible(fn (Get $get, ?GovernanceContent $record): bool => self::pageIs($get, $record, GovernanceContentPage::Compliance))
                            ->columnSpanFull(),
                        Select::make('document_id')
                            ->label('Document to download')
                            ->options(fn (Get $get, ?GovernanceContent $record): array => self::documentOptions($get, $record))
                            ->getOptionLabelFromRecordUsing(fn (InvestorDocument $document): string => self::documentOptionLabel($document))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->helperText('The document visitors download from this page. Only published documents are listed — upload one under Investors & Governance → Investor Documents first.'),
                        Placeholder::make('selected_document_file')
                            ->label('Selected document file')
                            ->content(function (Get $get): HtmlString|string {
                                $documentId = $get('document_id');

                                if (blank($documentId)) {
                                    return 'No document selected yet.';
                                }

                                $document = InvestorDocument::query()->with('file')->find((int) $documentId);

                                if ($document === null) {
                                    return 'The selected document could not be found.';
                                }

                                $file = $document->file;

                                if ($file === null) {
                                    return e($document->title).' — no file attached to this document yet.';
                                }

                                $url = app(MediaUrlResolver::class)->absoluteUrl($file);
                                $name = e($file->original_name ?: $file->title);
                                $meta = e(strtoupper((string) $file->extension).' · '.$file->formattedSize().' · Uploaded '.$file->created_at->format('d M Y'));

                                return new HtmlString(
                                    $name.'<br><span>'.$meta.'</span><br>'
                                    .'<a href="'.e($url).'" target="_blank" rel="noopener">Preview</a>'
                                    .' · <a href="'.e($url).'" target="_blank" rel="noopener" download>Download</a>',
                                );
                            })
                            ->columnSpanFull(),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished pages never appear on the public site. A page needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (?GovernanceContent $record): array => self::publishOptions($record))
                            ->disableOptionWhen(fn (string $value, ?GovernanceContent $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Saving never publishes. Schedule it for later here, or use the Publish button at the top when the page is ready — publishing records your approval.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the page after approval.'),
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

    private static function pageIs(Get $get, ?GovernanceContent $record, GovernanceContentPage $page): bool
    {
        $value = $get('page') ?? $record?->page?->value;

        return $value === $page->value;
    }

    /**
     * What the document picker shows for one published document: the
     * title and type an editor recognises, plus the file facts that
     * tell it apart from another document with a similar title — type,
     * size and upload date. A document with no file yet says so plainly.
     */
    public static function documentOptionLabel(InvestorDocument $document): string
    {
        $label = $document->title.' — '.($document->type?->name ?? 'Uncategorised');

        $file = $document->file;

        if ($file === null) {
            return $label.' · No file attached';
        }

        return $label
            .' · '.strtoupper((string) $file->extension)
            .' · '.$file->formattedSize()
            .' · '.$file->created_at->format('d M Y');
    }

    /**
     * Published documents offered as the page download. The Code of
     * Conduct page offers Code of Conduct documents; the Compliance page
     * offers any published document (usually the compliance status).
     *
     * @return array<int, string>
     */
    private static function documentOptions(Get $get, ?GovernanceContent $record): array
    {
        $value = $get('page') ?? $record?->page?->value;

        $query = InvestorDocument::query()->published()->ordered()->with(['file', 'type']);

        if ($value === GovernanceContentPage::CodeOfConduct->value) {
            $query->forHub(InvestorDocumentType::HUB_CODE_OF_CONDUCT);
        }

        return $query->get()->mapWithKeys(fn (InvestorDocument $document): array => [
            $document->getKey() => self::documentOptionLabel($document),
        ])->all();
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
    private static function publishOptions(?GovernanceContent $record = null): array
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
    private static function allowedStatuses(?GovernanceContent $record = null): array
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

        return $actor instanceof User && $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH);
    }
}
