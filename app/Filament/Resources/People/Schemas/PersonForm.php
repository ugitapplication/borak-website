<?php

namespace App\Filament\Resources\People\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Models\Redirect;
use App\Models\User;
use App\Rules\ValidPersonSlug;
use App\Support\Permissions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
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
            // Single column: Filament's default is a 2-column grid,
            // so Identity filled the left column while Committees -
            // the only short section - sat alone on the right,
            // leaving a big empty void below it. Every section now
            // stacks full-width, in reading order.
            ->columns(1)
            ->components([
                // Shared editor styles (status card, pills) — the same
                // partial Pages renders; without it the card HTML renders
                // unstyled.
                View::make('filament.partials.editor-styles')
                    ->columnSpanFull(),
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
                            ->rule(new ValidPersonSlug($record?->getKey()))
                            ->live(onBlur: true)
                            ->helperText(fn (Get $get): string => self::slugHelperText($record, $get('slug'))),
                        TextInput::make('position_title')
                            ->label('Position')
                            ->required()
                            ->maxLength(150)
                            // Full width: long titles ("CONSULTANT DIRECTOR
                            // BUSINESS") were cut off mid-word in the
                            // half-width input.
                            ->columnSpanFull()
                            ->helperText('The public role, for example “Chairman” or “Director”.'),
                        TextInput::make('credentials')
                            ->label('Credentials')
                            ->maxLength(150)
                            ->helperText('Optional. Letters after the name, for example “FCA, FCS”. Shown after the name on the card and detail page.'),
                        TextInput::make('representing')
                            ->label('Representing')
                            ->maxLength(150)
                            ->helperText('Optional. The organisation this director represents, for example “Unique Group”. Shown on the card and detail page only when set.'),
                        DatePicker::make('appointed_on')
                            ->label('Appointed on')
                            // Non-native, so the format below is honoured:
                            // a native date input renders in the browser's
                            // own locale (mm/dd/yyyy), ignoring it.
                            ->native(false)
                            // Bangladesh format, not the browser's US
                            // mm/dd/yyyy placeholder.
                            ->displayFormat('d/m/Y')
                            ->helperText('The date the director joined the board. Leave blank when it is not verified.'),
                    ])
                    ->columns(2),
                Section::make('Teams & memberships')
                    ->description('The teams this person belongs to, with the designation held in each team.')
                    ->schema([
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
                                    // Full width: long designations were cut
                                    // off mid-word in the half-width input.
                                    ->columnSpanFull()
                                    ->helperText('The title shown for this team, for example “Managing Director”. Leave blank to use the Position above.'),
                                TextInput::make('display_order')
                                    ->label('Order in this team')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Lower numbers appear first in this team. Drag rows to reorder — the numbers follow the row order when saved.'),
                                Toggle::make('is_primary')
                                    ->label('Primary team')
                                    ->helperText('The main team — shown as the category on the detail page. Exactly one team is primary.')
                                    ->default(false),
                            ])
                            ->columns(2)
                            ->reorderable(true)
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
                            ->label('Order across all teams (tiebreak)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first. The public list orders people by their order in each team first — this number only breaks ties between people with the same order in a team.'),
                    ]),
                Section::make('Committees')
                    ->description('The committees this person sits on, with the role held in each.')
                    ->schema([
                        // Live records keep their committees read-only
                        // here (the pending snapshot carries no committees
                        // yet), but the editor still needs to SEE them —
                        // the disabled repeater alone showed no list at
                        // all. Display only: this view submits nothing.
                        View::make('filament.resources.people.partials.committees-readonly')
                            ->viewData(['committees' => $record !== null ? self::committeeListRows($record) : []])
                            ->visible(fn (): bool => $record !== null && ($record->isPublished() || $record->isChanged()))
                            ->columnSpanFull(),
                        Repeater::make('committees')
                            ->label('Committees')
                            ->schema([
                                Select::make('committee_id')
                                    ->label('Committee')
                                    ->options(fn (): array => self::committeeOptions())
                                    ->required()
                                    ->searchable()
                                    ->native(false),
                                TextInput::make('role')
                                    ->label('Role in this committee')
                                    ->maxLength(32)
                                    ->default('Member')
                                    ->placeholder('e.g. Chairperson, Member of the Committee')
                                    ->helperText('Shown on the public committee page, exactly as typed.'),
                                TextInput::make('display_order')
                                    ->label('Order')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Lower numbers appear first. Drag rows to reorder — the numbers follow the row order when saved.'),
                            ])
                            ->columns(3)
                            ->reorderable(true)
                            ->addActionLabel('Add committee')
                            ->default(fn (?Person $record): array => $record !== null
                                ? self::committeeRows($record)
                                : [])
                            ->afterStateHydrated(function (Repeater $component, ?Person $record): void {
                                // Same pattern as the memberships repeater:
                                // default() only applies when the form is
                                // filled without data (create). On edit the
                                // form is filled from the record, and this
                                // field is not a model attribute, so the
                                // committees are loaded here instead. Never
                                // overwrite state the editor already has.
                                if ($record === null || ! $record->exists) {
                                    return;
                                }

                                if (filled($component->getState())) {
                                    return;
                                }

                                $component->state(self::committeeRows($record));
                            })
                            ->itemLabel(function (array $state): ?string {
                                $committeeId = is_numeric($state['committee_id'] ?? null) ? (int) $state['committee_id'] : null;
                                $committee = $committeeId !== null ? Committee::query()->find($committeeId) : null;

                                return $committee?->name ?? 'Committee membership';
                            })
                            // A live record saves its edits as pending
                            // changes, and the pending snapshot carries no
                            // committees yet — editing them here would
                            // silently drop the change. Until that chain is
                            // wired, committees on a live record are changed
                            // from the committee itself, where member edits
                            // are snapshotted. The repeater stays dehydrated
                            // so the live rows still submit unchanged.
                            ->disabled(fn (): bool => $record !== null && ($record->isPublished() || $record->isChanged()))
                            ->dehydrated(true)
                            ->helperText(fn (): string => ($record !== null && ($record->isPublished() || $record->isChanged()))
                                ? 'This record is live, so its committees are read-only here for now. Change them from the committee itself — this list updates once that change is published.'
                                : 'The committees this person sits on. The chair of a committee is set on the committee itself — set the role here to match (for example “Chairperson”).')
                            ->columnSpanFull(),
                    ]),
                Section::make('Portrait')
                    ->description('A public image from the Media Library. When empty, the public card shows a typographic monogram instead.')
                    ->schema([
                        MediaPickerField::make('photo_media_id')
                            ->label('Portrait image')
                            ->helperText('Choose from the Media Library, upload a new image, or paste an image URL. Only public images are used.'),
                    ]),
                Section::make('Biography')
                    ->description('The approved biography, shown on the public detail page.')
                    ->schema([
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
                    ]),
                Section::make('Message')
                    ->description('The leader’s message in their own words, shown on the detail page.')
                    ->schema([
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
                    ]),
                Section::make('Message document')
                    ->description('Optional. The full message as a PDF, shown as a button on the detail page.')
                    ->schema([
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
                        // The portrait picker is image-only (its library,
                        // filters and upload endpoint accept images, never
                        // documents), so a PDF cannot be picked through it.
                        // Upload-in-place for PDFs is the Filament upload
                        // beside the library select instead — the same
                        // pairing ProjectForm uses for brochures and
                        // documents. An upload replaces the selection above.
                        FileUpload::make('message_document_upload')
                            ->label('Upload a new message PDF')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize((int) ceil(config('media.max_file_size', 10 * 1024 * 1024) / 1024))
                            ->storeFiles(false)
                            ->visible(fn (): bool => Auth::user()?->can(Permissions::MEDIA_UPLOAD) ?? false)
                            ->helperText('Upload a PDF here and it is added to the Media Library as a public document and attached. An upload replaces the document selected above.')
                            ->columnSpanFull(),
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
                            ->helperText(fn (): string => self::publicationHelperText($record)),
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
                            ->visible(fn (): bool => self::canSubmitReview()),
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

    private static function canSubmitReview(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PEOPLE_SUBMIT_REVIEW);
    }

    /**
     * The slug hint, adapted to the record: on create it is the plain
     * explainer; on a published record with a changed address it says a
     * redirect will be created; once a redirect exists it names the old
     * address instead of repeating the breakage warning. Same
     * match-on-state pattern as PageForm's address helper.
     */
    private static function slugHelperText(?Person $record, mixed $slug): string
    {
        $base = 'The address of the director’s public page, for example “salina-ali”. Leave blank to generate it from the name.';

        if ($record === null || ! $record->exists) {
            return $base;
        }

        $redirects = self::redirectsPointingAt($record);

        if ($redirects !== []) {
            return $base.' A redirect from '.implode(', ', $redirects).' to this address was saved.';
        }

        $typed = Str::slug((string) ($slug ?? ''));

        if ($record->isPublished() && $typed !== '' && $typed !== $record->slug) {
            return $base.' Changing a published slug breaks links shared in filings. Saving will create a redirect from the old address to the new one.';
        }

        return $base;
    }

    /**
     * Redirect sources (old leadership addresses) currently pointing at
     * this record's public page, oldest first.
     *
     * @return list<string>
     */
    private static function redirectsPointingAt(Person $record): array
    {
        return Redirect::query()
            ->where('is_active', true)
            ->where('target_url', '/company/leadership/'.$record->slug)
            ->orderBy('source_path')
            ->pluck('source_path')
            ->all();
    }

    /**
     * The publication hint, adapted to the record state: on create there
     * is no Publish button at the top, and on a Published record the
     * header shows Unpublish instead — the old static text promised the
     * button on both. The state is re-read, because the schema is built
     * before a save runs in the same request.
     */
    private static function publicationHelperText(?Person $record): string
    {
        $fresh = $record !== null ? ($record->fresh() ?? $record) : null;

        if ($fresh === null) {
            return self::canPublish()
                ? 'Saving never publishes. After saving, publish the record from its Edit page, only after the identity and biography have been verified.'
                : 'You can save drafts. A user with publish permission must publish or schedule the record.';
        }

        if ($fresh->publication_status === PublicationStatus::Draft) {
            return self::canPublish()
                ? 'Saving never publishes. Publish from the Publish button at the top, only after the identity and biography have been verified.'
                : 'You can save drafts. A user with publish permission must publish or schedule the record.';
        }

        if ($fresh->publication_status === PublicationStatus::Scheduled) {
            return 'This record is scheduled to publish. Saving never publishes it sooner.'
                .(self::canPublish() ? ' Cancel the schedule from the Cancel schedule button at the top to keep it a draft.' : '');
        }

        if ($fresh->publication_status === PublicationStatus::Changed) {
            return self::canPublish()
                ? 'This record is live with pending edits. Saving updates the pending edits — publish them from the Publish changes button at the top.'
                : 'This record is live with pending edits. Saving updates the pending edits — a user with publish permission must publish them.';
        }

        return self::canPublish()
            ? 'This record is published. Saving holds your edits as pending changes — a Publish changes button will appear at the top once you have saved edits to publish.'
            : 'This record is published. Saving holds your edits as pending changes — a user with publish permission must publish them.';
    }

    /**
     * Committees offered for membership: every committee, in display
     * order. Membership itself is not public until both sides are
     * published, so drafts are offered too.
     *
     * @return array<int, string>
     */
    private static function committeeOptions(): array
    {
        return Committee::query()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The repeater rows for an existing record: one row per committee,
     * in membership order, with the stored role.
     *
     * @return array<int, array{committee_id: int, role: string, display_order: int}>
     */
    private static function committeeRows(Person $record): array
    {
        return $record->committees()
            ->orderByPivot('display_order')
            ->orderBy('committees.name')
            ->get()
            ->map(fn (Committee $committee): array => [
                'committee_id' => $committee->getKey(),
                'role' => filled($committee->pivot->role) ? (string) $committee->pivot->role : 'Member',
                'display_order' => (int) $committee->pivot->display_order,
            ])
            ->values()
            ->all();
    }

    /**
     * The read-only committee list for a live record: name, role, and a
     * link to the committee itself (where memberships are changed while
     * the record is live). Display only — nothing here submits.
     *
     * @return array<int, array{name: string, role: string, url: string}>
     */
    private static function committeeListRows(Person $record): array
    {
        return $record->committees()
            ->orderByPivot('display_order')
            ->orderBy('committees.name')
            ->get()
            ->map(fn (Committee $committee): array => [
                'name' => $committee->name,
                'role' => filled($committee->pivot->role) ? (string) $committee->pivot->role : 'Member',
                'url' => CommitteeResource::getUrl('edit', ['record' => $committee]),
            ])
            ->values()
            ->all();
    }
}
