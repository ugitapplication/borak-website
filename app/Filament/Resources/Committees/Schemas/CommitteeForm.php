<?php

namespace App\Filament\Resources\Committees\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CommitteeForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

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
                        Select::make('committee_type_id')
                            ->label('Committee type')
                            ->options(fn (?Committee $record): array => self::typeOptions($record))
                            ->required()
                            ->native(false)
                            ->helperText('Types are managed under Investors & Governance → Committee Types. Renaming a type updates every page that shows it.'),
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
                                    ->helperText('Lower numbers appear first.'),
                            ])
                            ->columns(3)
                            ->reorderable(false)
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
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Publication')
                    ->description('Drafts and unpublished committees never appear on the public site. A committee needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publishing this committee records your approval.'
                                : 'You can save drafts. A user with publish permission must publish the committee after approval.'),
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
     * The repeater rows for an existing committee: one row per member,
     * in membership order, with the stored role.
     *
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

        return $actor instanceof User && $actor->can(Permissions::COMMITTEES_PUBLISH);
    }
}
