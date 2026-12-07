<?php

namespace App\Filament\Resources\People\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\Schemas\PublicationPanel;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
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
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Exists;

class PersonForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Identity')
                    ->description('Use the person’s verified professional name, role and approved biography.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(150)
                            ->autofocus()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                // Only seed the slug while it is still empty, so a
                                // manually edited address is never overwritten.
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Page address (slug)')
                            ->maxLength(150)
                            ->unique('people', 'slug', ignoreRecord: true)
                            ->live(onBlur: true)
                            ->helperText('The address of the director’s public page, for example “salina-ali”. Leave blank to generate it from the name. Changing a published slug breaks links shared in filings.'),
                        TextInput::make('position_title')
                            ->label('Position')
                            ->required()
                            ->maxLength(150)
                            ->helperText('The public role, for example “Chairman” or “Director”.'),
                        TextInput::make('credentials')
                            ->label('Credentials')
                            ->maxLength(150)
                            ->helperText('Optional. Letters after the name, for example “FCA, FCS”. Shown after the name on the card and detail page.'),
                        TextInput::make('representing')
                            ->label('Representing')
                            ->maxLength(150)
                            ->helperText('Optional. The organisation this director represents, for example “Unique Group”. Shown on the card and detail page only when set.'),
                        Repeater::make('memberships')
                            ->label('Teams & memberships')
                            ->schema([
                                Select::make('leadership_group_id')
                                    ->label('Team')
                                    ->options(fn (?Person $record): array => self::groupOptions($record))
                                    ->required()
                                    ->native(false)
                                    ->helperText('Teams are managed under Content → Leadership Groups. Renaming a team updates every page that shows it.'),
                                TextInput::make('designation')
                                    ->label('Designation in this team')
                                    ->maxLength(150)
                                    ->placeholder('Same as the Position above')
                                    ->helperText('The title shown for this team, for example “Managing Director”. Leave blank to use the Position above.'),
                                TextInput::make('display_order')
                                    ->label('Order')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Lower numbers appear first in this team.'),
                                Toggle::make('is_primary')
                                    ->label('Primary team')
                                    ->helperText('The main team — shown as the category on the detail page. Exactly one team is primary.')
                                    ->default(false),
                            ])
                            ->columns(2)
                            ->reorderable(false)
                            ->minItems(1)
                            ->addActionLabel('Add team membership')
                            ->default(fn (?Person $record): array => $record !== null
                                ? self::membershipRows($record)
                                : self::defaultMembershipRows())
                            ->afterStateHydrated(function (Repeater $component, ?Person $record): void {
                                // default() only applies when the form is
                                // filled without data (create). On edit the
                                // form is filled from the record, and this
                                // field is not a model attribute, so the
                                // memberships are loaded here instead.
                                // Never overwrite state the editor already
                                // has (a re-hydration after their edits).
                                if ($record === null || ! $record->exists) {
                                    return;
                                }

                                if (filled($component->getState())) {
                                    return;
                                }

                                $component->state(self::membershipRows($record));
                            })
                            ->itemLabel(function (array $state): ?string {
                                $groupId = is_numeric($state['leadership_group_id'] ?? null) ? (int) $state['leadership_group_id'] : null;
                                $group = $groupId !== null ? LeadershipGroup::query()->find($groupId) : null;

                                return $group?->name ?? 'Team membership';
                            })
                            ->helperText('A person can belong to several teams with a different designation in each — the Board as Managing Director and the Management Team as a Member, for example. At least one team is required.')
                            ->columnSpanFull(),
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        DatePicker::make('appointed_on')
                            ->label('Appointed on')
                            ->helperText('The date the director joined the board. Leave blank when it is not verified.'),
                        RichEditor::make('bio')
                            ->label('Biography')
                            ->fileAttachments(false)
                            ->plugins([MediaImagePlugin::make()])
                            ->helperText('Formatted biography. Keep it concise (about 250 words) — facts and credentials must be verified before publication.')
                            ->columnSpanFull(),
                        Textarea::make('other_appointments')
                            ->label('Other current appointments')
                            ->rows(4)
                            ->maxLength(2000)
                            ->helperText('One appointment per line, for example “Director, Unique Group”. Only verified appointments.')
                            ->columnSpanFull(),
                        TextInput::make('quote')
                            ->label('Pull-quote')
                            ->maxLength(255)
                            ->helperText('Optional. One strong line from the message, shown large beside the portrait on the homepage.')
                            ->columnSpanFull(),
                        RichEditor::make('message')
                            ->label('Message')
                            ->fileAttachments(false)
                            ->plugins([MediaImagePlugin::make()])
                            ->helperText('Formatted message in the leader’s own voice — separate from the biography. Shown on the director’s detail page and in the leadership messages section.')
                            ->columnSpanFull(),
                        Select::make('message_document_media_id')
                            ->label('Message document (PDF)')
                            ->relationship(
                                name: 'messageDocument',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->where('visibility', Media::VISIBILITY_PUBLIC),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Media $record): string => ($record->title ?: $record->original_name).' · PDF · '.$record->formattedSize())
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
                                    ->where('extension', 'pdf')
                                    ->whereNull('deleted_at'),
                            )
                            ->helperText('Optional. The full message as a PDF (for example, the annual-report extract). Only public PDFs are used; the button appears on the detail page only when a PDF is attached.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Portrait')
                    ->description('A public image from the Media Library. When empty, the public card shows a typographic monogram instead.')
                    ->schema([
                        MediaPickerField::make('photo_media_id')
                            ->label('Portrait image')
                            ->helperText('Choose from the Media Library, upload a new image, or paste an image URL. Only public images are used.'),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished records never appear on the public site.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (?Person $record): array => self::publishOptions($record))
                            ->disableOptionWhen(fn (string $value, ?Person $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Saving never publishes. Schedule it for later here, or publish from the Publish button at the top, only after the identity and biography have been verified.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the record.'),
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
                            ->helperText('When on, this record must be submitted and approved by a reviewer before it can be published. When off, anyone with publish permission publishes it directly.')
                            ->visible(fn (): bool => self::canApprove()),
                    ]),
            ]);
    }

    /**
     * Groups offered for selection: active ones only, plus the record's
     * own (possibly inactive) groups when editing.
     *
     * @return array<int, string>
     */
    private static function groupOptions(?Person $record): array
    {
        $ownIds = $record?->exists
            ? $record->groups()->pluck('leadership_groups.id')->all()
            : [];

        return LeadershipGroup::query()
            ->where(function (Builder $query) use ($ownIds): void {
                $query->active();

                if ($ownIds !== []) {
                    $query->orWhereIn('id', $ownIds);
                }
            })
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The repeater rows for an existing record: one row per membership,
     * in membership order.
     *
     * @return array<int, array{leadership_group_id: int, designation: string|null, display_order: int, is_primary: bool}>
     */
    private static function membershipRows(Person $record): array
    {
        return $record->groups()
            ->orderByPivot('display_order')
            ->orderBy('leadership_groups.sort_order')
            ->get()
            ->map(fn (LeadershipGroup $group): array => [
                'leadership_group_id' => $group->getKey(),
                'designation' => $group->pivot->designation,
                'display_order' => (int) $group->pivot->display_order,
                'is_primary' => (bool) $group->pivot->is_primary,
            ])
            ->values()
            ->all();
    }

    /**
     * The repeater rows for a new record: a single board membership,
     * primary, with no designation (so the Position is used). When no
     * board group exists yet the team is left blank for the editor.
     *
     * @return array<int, array{leadership_group_id: int|null, designation: string|null, display_order: int, is_primary: bool}>
     */
    private static function defaultMembershipRows(): array
    {
        return [[
            'leadership_group_id' => LeadershipGroup::board()?->getKey(),
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]];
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
    private static function publishOptions(?Person $record = null): array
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
    private static function allowedStatuses(?Person $record = null): array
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

        return $actor instanceof User && $actor->can(Permissions::PEOPLE_PUBLISH);
    }

    private static function canApprove(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PEOPLE_APPROVE);
    }
}
