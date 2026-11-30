<?php

namespace App\Filament\Resources\Committees\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use App\Support\Permissions;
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
                            ->helperText('The committee chair, shown first on the public page.'),
                        Select::make('members')
                            ->label('Members')
                            ->relationship(
                                name: 'members',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => self::boardMembersQuery($query),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Person $record): string => $record->name.($record->position_title ? ' — '.$record->position_title : ''))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->helperText('Published board members of this committee. Every member starts with the role “Member”.'),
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
            ->whereHas('group', fn (Builder $group): Builder => $group->where('is_board', true))
            ->where('publication_status', PublicationStatus::Published->value);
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
