<?php

namespace App\Filament\Resources\Committees\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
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
            ->helperText('Types are managed from the Committees list — use “Manage types” there, or create one here with the + button. Renaming a type updates every page that shows it.');

        if (Auth::user() instanceof User && Auth::user()->can(Permissions::COMMITTEE_TYPES_CREATE)) {
            $typeSelect
                ->createOptionForm([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: CommitteeType::class)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                            if (blank($get('slug')) && filled($state)) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(table: CommitteeType::class)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->helperText('Lowercase letters, numbers and single hyphens.'),
                    Textarea::make('description')
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->createOptionUsing(fn (array $data): int => CommitteeType::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'sort_order' => 0,
                    'is_active' => true,
                ])->getKey());
        }

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Committee')
                    ->description('The committee name and charter visitors see on the Governance pages. Use the verified name and charter.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(150)
                            ->autofocus(),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->maxLength(150)
                            ->helperText('Leave blank to generate it from the name. Letters, numbers and hyphens only, for example “audit-committee”.'),
                        $typeSelect,
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Textarea::make('charter')
                            ->label('Charter')
                            ->rows(6)
                            ->maxLength(5000)
                            ->helperText('The committee’s charter or terms of reference, in plain language. Published only after verification.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Membership')
                    ->description('Only published board members can be chosen. The chair is shown first on the public page.')
                    ->schema([
                        Placeholder::make('no_board_members')
                            ->label('')
                            ->content(fn (): HtmlString => new HtmlString('No published board members yet. <a href="'.e(PersonResource::getUrl('index')).'">Add them under Leadership</a> first, then come back here.'))
                            ->visible(fn (): bool => self::memberOptions() === [])
                            ->columnSpanFull(),
                        Select::make('chair_person_id')
                            ->label('Chair')
                            ->relationship(
                                name: 'chair',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => self::boardMembersQuery($query),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Person $record): string => $record->name.($record->position_title ? ' — '.$record->position_title : ''))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->visible(fn (?Committee $record): bool => $record !== null || filled(self::memberOptions()))
                            ->helperText('The committee chair, shown first on the public page. Choosing a chair adds them to the members below — set their role there (for example “Chairman” or “Chairperson”).'),
                        Repeater::make('members')
                            ->label('Members')
                            ->schema([
                                Select::make('person_id')
                                    ->label('Person')
                                    ->options(fn (): array => self::memberOptions())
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
                            ->helperText('Published board members of this committee. Every member’s role is shown on the public page.')
                            ->visible(fn (?Committee $record): bool => $record !== null || filled(self::memberOptions()))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Headings (optional)')
                    ->description('Only if this committee needs different headings from the defaults.')
                    ->collapsed()
                    ->schema([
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
                Section::make('Publication')
                    ->description('Drafts and unpublished committees never appear on the public site. A committee needs approval by a user with approval permission before it can be published.')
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
                                ? 'Saving never publishes. Schedule it for later here, or use the Publish button at the top when the committee is ready — publishing records your approval.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the committee after approval.'),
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
     * People offered as members: published board members, name plus
     * position so two people with similar names stay apart.
     *
     * @return array<int, string>
     */
    private static function memberOptions(): array
    {
        return self::boardMembersQuery(Person::query())
            ->ordered()
            ->get(['id', 'name', 'position_title'])
            ->mapWithKeys(fn (Person $person): array => [
                $person->getKey() => $person->name.($person->position_title ? ' — '.$person->position_title : ''),
            ])
            ->all();
    }

    /**
     * @return array<int, array{person_id: int, role: string, display_order: int}>
     */
    private static function memberRows(Committee $record): array
    {
        return $record->members()
            ->orderByPivot('display_order')
            ->orderBy('people.name')
            ->get()
            ->map(fn (Person $person): array => [
                'person_id' => $person->getKey(),
                'role' => filled($person->pivot->role) ? (string) $person->pivot->role : 'Member',
                'display_order' => (int) $person->pivot->display_order,
            ])
            ->values()
            ->all();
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
