<?php

namespace App\Filament\Resources\Committees\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommitteeForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        $typeSelect = Select::make('committee_type_id')
            ->label('Committee type')
            ->options(fn (?Committee $record): array => self::typeOptions($record))
            ->required()
            ->native(false)
            ->helperText('Choose the kind of committee. Use the + button to add a new type.');

        if (Auth::user() instanceof User && Auth::user()->can(Permissions::COMMITTEE_TYPES_CREATE)) {
            $typeSelect
                ->createOptionForm([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: CommitteeType::class),
                    Textarea::make('description')
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->createOptionUsing(fn (array $data): int => CommitteeType::create([
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'sort_order' => 0,
                    'is_active' => true,
                ])->getKey());
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make('Committee')
                    ->description('The name and introduction visitors see on the Governance pages.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(150)
                            ->autofocus()
                            ->live(onBlur: true)
                            // Show the web address as the name is typed (only
                            // while it is still empty, so a deliberate address
                            // is never overwritten). On save a blank address is
                            // generated from the name anyway.
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->maxLength(150)
                            ->helperText('Leave blank and we will create it from the name, for example “audit-committee”.'),
                        $typeSelect,
                        RichEditor::make('charter')
                            ->label('Introduction (charter)')
                            ->maxLength(5000)
                            ->fileAttachments(false)
                            ->helperText('Shown under the committee name on the public page. Publish only verified text.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Membership')
                    ->description('Only published board members can be chosen. The chair appears first on the public page.')
                    ->schema([
                        Select::make('chair_person_id')
                            ->label('Chair')
                            ->relationship(
                                name: 'chair',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => self::boardMembersQuery($query)->with('photo'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Person $record): HtmlString => new HtmlString(self::personOptionLabel($record)))
                            ->allowHtml()
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->createOptionForm(fn (): array => self::createPersonForm())
                            ->createOptionUsing(fn (array $data): int => self::createPerson($data))
                            ->createOptionAction(fn (Action $action) => $action
                                ->hidden(! self::canCreatePeople())
                                ->modalHeading('Add a new person'))
                            ->helperText('Shown first on the public page. Use the + button to add a new person without leaving this page.'),
                        Select::make('chair_title')
                            ->label('Chair title')
                            ->options([
                                'Chairperson' => 'Chairperson',
                                'Member' => 'Member',
                            ])
                            ->default('Chairperson')
                            ->required()
                            ->native(false)
                            ->afterStateHydrated(function (Select $component, ?Committee $record): void {
                                if ($record === null || filled($component->getState())) {
                                    return;
                                }

                                $component->state(self::chairTitle($record));
                            })
                            ->helperText('The title shown for the chair on the public page. “Member” means no special title — the person’s own designation is shown instead.'),
                        Repeater::make('members')
                            ->label('Members')
                            ->schema([
                                Select::make('person_id')
                                    ->label('Person')
                                    ->options(fn (): array => self::memberOptions())
                                    ->allowHtml()
                                    ->required()
                                    ->searchable()
                                    ->native(false)
                                    ->createOptionForm(fn (): array => self::createPersonForm())
                                    ->createOptionUsing(fn (array $data): int => self::createPerson($data))
                                    ->createOptionAction(fn (Action $action) => $action
                                        ->hidden(! self::canCreatePeople())
                                        ->modalHeading('Add a new person')),
                                Select::make('role')
                                    ->label('Title in this committee')
                                    ->options([
                                        'Chairperson' => 'Chairperson',
                                        'Member' => 'Member',
                                    ])
                                    ->default('Member')
                                    ->required()
                                    ->native(false),
                                // No visible order number: the row sequence is
                                // the order, and saving rewrites the numbers to
                                // match it. A typed number would only ever be
                                // overwritten, which reads as a broken form.
                                TextInput::make('display_order')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->hidden()
                                    ->dehydrated(),
                            ])
                            ->columns(2)
                            ->reorderable(true)
                            ->addActionLabel('Add member')
                            ->default(fn (?Committee $record): array => $record !== null
                                ? self::memberRows($record)
                                : [])
                            ->afterStateHydrated(function (Repeater $component, ?Committee $record): void {
                                // default() only applies when the form is
                                // filled without data (create). On edit the
                                // form is filled from the record, and this
                                // field is not a model attribute, so the
                                // members are loaded here instead. Never
                                // overwrite state the editor already has.
                                if ($record === null || ! $record->exists) {
                                    return;
                                }

                                if (filled($component->getState())) {
                                    return;
                                }

                                $component->state(self::memberRows($record));
                            })
                            ->itemLabel(function (array $state): ?string {
                                $personId = is_numeric($state['person_id'] ?? null) ? (int) $state['person_id'] : null;
                                $person = $personId !== null ? Person::query()->find($personId) : null;

                                return $person?->name ?? 'Committee member';
                            })
                            ->helperText('Drag rows to reorder — the top row appears first. The chair is not listed here; set their title in the Chair title field above.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Advanced settings (optional)')
                    ->description('Display order and custom headings — most committees never need these. The committees list can also be reordered by dragging rows there.')
                    ->collapsed()
                    ->schema([
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Committees with lower numbers appear first on the committees list.')
                            ->columnSpanFull(),
                        TextInput::make('members_heading')
                            ->label('Members heading')
                            ->maxLength(150)
                            ->placeholder('e.g. NR Committee Members')
                            ->helperText('Heading shown above the members on the public committee page. Leave empty to use the committee name followed by “Members”.')
                            ->columnSpanFull(),
                        TextInput::make('chair_heading')
                            ->label('Chair heading')
                            ->maxLength(150)
                            ->placeholder('e.g. Chairman of the Committee')
                            ->helperText('Heading shown above the chair on the public committee page. Leave empty to use “Chair of the committee”.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Publishing')
                    ->description('Draft committees are visible only in admin, never on the public site. Saving never publishes.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (?Committee $record): array => self::publishOptions($record))
                            ->disableOptionWhen(fn (string $value, ?Committee $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Keep it as a Draft, or Schedule it for a future date. To publish now: save first, then press Publish at the top — publishing also records your approval.'
                                : 'You can save drafts. Someone with publish permission must publish it after approval.'),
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

    private static function boardMembersQuery(Builder $query): Builder
    {
        return $query
            ->whereHas('groups', fn (Builder $group): Builder => $group->where('is_board', true))
            ->where('publication_status', PublicationStatus::Published->value);
    }

    /**
     * People offered as members: published board members, shown with
     * their photo (or initials) so two people with similar names stay
     * apart at a glance.
     *
     * @return array<int, string>
     */
    private static function memberOptions(): array
    {
        return self::boardMembersQuery(Person::query())
            ->ordered()
            ->with('photo')
            ->get(['id', 'name', 'position_title'])
            ->mapWithKeys(fn (Person $person): array => [
                $person->getKey() => self::personOptionLabel($person),
            ])
            ->all();
    }

    private static function personOptionLabel(Person $person): string
    {
        $photoUrl = $person->photoUrl('thumb', absolute: true);

        $avatar = $photoUrl !== null
            ? '<img src="'.e($photoUrl).'" alt="" style="width:32px;height:32px;border-radius:9999px;object-fit:cover;flex-shrink:0;">'
            : '<span style="width:32px;height:32px;border-radius:9999px;background:#0f298f;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;flex-shrink:0;">'.e(self::monogram($person->name)).'</span>';

        return '<span style="display:flex;align-items:center;gap:0.5rem;min-width:0;">'
            .$avatar
            .'<span style="min-width:0;">'
            .'<span style="display:block;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'.e($person->name).'</span>'
            .'<span style="display:block;font-size:12px;color:#6b7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'.e($person->position_title ?? '').'</span>'
            .'</span></span>';
    }

    private static function monogram(string $name): string
    {
        $initials = '';

        foreach (array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Members without the chair: the chair's title lives in the Chair
     * title field, so the chair never appears as a member row.
     *
     * @return array<int, array{person_id: int, role: string, display_order: int}>
     */
    private static function memberRows(Committee $record): array
    {
        $chairId = $record->chair_person_id;

        return $record->members()
            ->orderByPivot('display_order')
            ->orderBy('people.name')
            ->get()
            ->reject(fn (Person $person): bool => $chairId !== null && $person->getKey() === $chairId)
            ->map(fn (Person $person): array => [
                'person_id' => $person->getKey(),
                'role' => Committee::canonicalRole($person->pivot->role),
                'display_order' => (int) $person->pivot->display_order,
            ])
            ->values()
            ->all();
    }

    private static function chairTitle(Committee $record): string
    {
        return Committee::canonicalRole($record->chairRole(), 'Chairperson');
    }

    /**
     * @return array<int, mixed>
     */
    private static function createPersonForm(): array
    {
        return [
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->maxLength(255),
            TextInput::make('position_title')
                ->label('Designation')
                ->required()
                ->maxLength(150)
                ->helperText('Shown under the name in the picker and on the public page.'),
            MediaPickerField::make('photo_media_id')
                ->label('Portrait image')
                ->helperText('Optional. When empty, the picker shows the person’s initials.'),
        ];
    }

    private static function canCreatePeople(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User
            && $actor->can(Permissions::PEOPLE_CREATE)
            && $actor->can(Permissions::PEOPLE_PUBLISH);
    }

    /**
     * Creates the person as a published board member, so they can be
     * picked straight away. A draft person would never appear in the
     * picker, which is exactly the round trip this replaces.
     */
    private static function createPerson(array $data): int
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $board = LeadershipGroup::board();

        if ($board === null) {
            throw ValidationException::withMessages([
                'name' => 'The Board leadership group is missing, so the person cannot be added as a board member.',
            ]);
        }

        $person = Person::create([
            'name' => trim((string) $data['name']),
            'position_title' => trim((string) $data['position_title']),
            'photo_media_id' => $data['photo_media_id'] ?? null,
            'publication_status' => PublicationStatus::Published->value,
            'published_at' => now(),
            'requires_review' => false,
            'created_by' => $actor->getKey(),
            'updated_by' => $actor->getKey(),
            'approved_by' => $actor->can(Permissions::PEOPLE_APPROVE) ? $actor->getKey() : null,
            'approved_at' => $actor->can(Permissions::PEOPLE_APPROVE) ? now() : null,
        ]);

        $person->syncMemberships([[
            'leadership_group_id' => $board->getKey(),
            'designation' => trim((string) $data['position_title']),
            'display_order' => 0,
            'is_primary' => true,
        ]]);

        return $person->getKey();
    }

    /**
     * Types offered for selection: active ones only, plus the record's
     * own (possibly inactive) type when editing.
     *
     * @return array<int, string>
     */
    private static function typeOptions(?Committee $record): array
    {
        return CommitteeType::query()
            ->where(function (Builder $query) use ($record): void {
                $query->active();

                if ($record?->exists && $record->committee_type_id) {
                    $query->orWhere('id', $record->committee_type_id);
                }
            })
            ->ordered()
            ->pluck('name', 'id')
            ->all();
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
    private static function publishOptions(?Committee $record = null): array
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
     * The current status is always allowed: Filament rejects a form whose
     * saved value is a disabled option. A Changed record's form may still
     * hold "Published" from before the save that flipped it to Changed —
     * Published must stay enabled, or the next save fails validation on
     * the stale value. Selecting Published for a Changed record just keeps
     * it Changed: saving never publishes.
     *
     * @return array<int, string>
     */
    private static function allowedStatuses(?Committee $record = null): array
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

        return $actor instanceof User && $actor->can(Permissions::COMMITTEES_PUBLISH);
    }
}
