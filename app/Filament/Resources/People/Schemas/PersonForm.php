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
