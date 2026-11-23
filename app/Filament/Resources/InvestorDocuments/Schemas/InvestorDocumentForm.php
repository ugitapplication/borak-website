<?php

namespace App\Filament\Resources\InvestorDocuments\Schemas;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Media;
use App\Models\User;
use App\Support\Permissions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Exists;

class InvestorDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Document')
                    ->description('The title and category visitors see on the Investors and Governance pages. Use the verified document title.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(200)
                            ->autofocus(),
                        Select::make('category')
                            ->label('Category')
                            ->options(InvestorDocumentCategory::options())
                            ->required()
                            ->native(false)
                            ->helperText('The category decides which Investors or Governance page lists this document.'),
                        TextInput::make('year')
                            ->label('Year')
                            ->numeric()
                            ->integer()
                            ->minValue(1990)
                            ->maxValue(2100)
                            ->nullable()
                            ->helperText('The financial or reporting year, for example 2024. Leave blank if it does not apply.'),
                        TextInput::make('period_label')
                            ->label('Period')
                            ->maxLength(100)
                            ->nullable()
                            ->helperText('Optional. For example “Q3”, “Half-year” or “FY 2023-24”.'),
                        Textarea::make('summary')
                            ->label('Summary')
                            ->rows(4)
                            ->maxLength(2000)
                            ->helperText('Optional. One or two sentences shown under the title on the public page.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('File')
                    ->description('The file visitors download. Upload it in the Media Library first, then choose it here.')
                    ->schema([
                        Select::make('media_id')
                            ->label('Document file')
                            ->relationship(
                                name: 'file',
                                titleAttribute: 'title',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('category', Media::CATEGORY_DOCUMENT),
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
                                    ->where('category', Media::CATEGORY_DOCUMENT)
                                    ->whereNull('deleted_at'),
                            )
                            ->helperText('Only documents from the Media Library are available. A document without a file still lists on the public page as “to be published”.'),
                        Toggle::make('is_gated')
                            ->label('Sign-in required to download')
                            ->helperText('When on, only signed-in users can download this document. Leave off for public documents.')
                            ->default(false),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished documents never appear on the public site. A document needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publishing this document records your approval.'
                                : 'You can save drafts. A user with publish permission must publish the document after approval.'),
                    ]),
            ]);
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

        return $actor instanceof User && $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH);
    }
}
