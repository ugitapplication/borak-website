<?php

namespace App\Filament\Resources\People\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\LeadershipGroup;
use App\Models\Media;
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
                            ->autofocus(),
                        TextInput::make('position_title')
                            ->label('Position')
                            ->required()
                            ->maxLength(150)
                            ->helperText('The public role, for example “Chairman” or “Director”.'),
                        Select::make('leadership_group_id')
                            ->label('Leadership group')
                            ->options(fn (?Person $record): array => self::groupOptions($record))
                            ->default(fn (): ?int => LeadershipGroup::board()?->getKey())
                            ->required()
                            ->native(false)
                            ->helperText('Groups are managed under Content → Leadership Groups. Renaming a group updates every page that shows it.'),
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Textarea::make('bio')
                            ->label('Biography')
                            ->rows(6)
                            ->maxLength(5000)
                            ->helperText('Optional. Facts and credentials must be verified before publication.')
                            ->columnSpanFull(),
                        TextInput::make('quote')
                            ->label('Pull-quote')
                            ->maxLength(255)
                            ->helperText('Optional. One strong line from the message, shown large beside the portrait on the homepage.')
                            ->columnSpanFull(),
                        Textarea::make('message')
                            ->label('Message')
                            ->rows(10)
                            ->maxLength(10000)
                            ->helperText('Optional. The leader’s own public message, in the first person — separate from the biography. Separate paragraphs with a blank line.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Portrait')
                    ->description('A public image from the Media Library. When empty, the public card shows a typographic monogram instead.')
                    ->schema([
                        Select::make('photo_media_id')
                            ->label('Portrait image')
                            ->relationship(
                                name: 'photo',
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
                            ->helperText('Only public images are available.'),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished records never appear on the public site.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publish only after the identity and biography have been verified.'
                                : 'You can save drafts. A user with publish permission must publish the record.'),
                    ]),
            ]);
    }

    /**
     * Groups offered for selection: active ones only, plus the record's
     * own (possibly inactive) group when editing.
     *
     * @return array<int, string>
     */
    private static function groupOptions(?Person $record): array
    {
        return LeadershipGroup::query()
            ->where(function (Builder $query) use ($record): void {
                $query->active();

                if ($record?->exists && $record->leadership_group_id) {
                    $query->orWhere('id', $record->leadership_group_id);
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

        return $actor instanceof User && $actor->can(Permissions::PEOPLE_PUBLISH);
    }
}
