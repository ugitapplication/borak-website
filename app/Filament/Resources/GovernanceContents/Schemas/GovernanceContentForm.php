<?php

namespace App\Filament\Resources\GovernanceContents\Schemas;

use App\Enums\GovernanceContentPage;
use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Filament\Schemas\PublicationPanel;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Permissions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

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
                            ->getOptionLabelFromRecordUsing(fn (InvestorDocument $document): string => $document->title.' — '.$document->category->label())
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->helperText('The document visitors download from this page. Only published documents are listed — upload one under Investors & Governance → Investor Documents first.'),
                    ]),
                Section::make('Publication')
                    ->description('Drafts and unpublished pages never appear on the public site. A page needs approval by a user with approval permission before it can be published.')
                    ->schema([
                        Select::make('publication_status')
                            ->label('Publication status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PublicationStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publishing this page records your approval.'
                                : 'You can save drafts. A user with publish permission must publish the page after approval.'),
                    ]),
            ]);
    }

    private static function pageIs(Get $get, ?GovernanceContent $record, GovernanceContentPage $page): bool
    {
        $value = $get('page') ?? $record?->page?->value;

        return $value === $page->value;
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

        $query = InvestorDocument::query()->published()->ordered();

        if ($value === GovernanceContentPage::CodeOfConduct->value) {
            $query->forCategory(InvestorDocumentCategory::CodeOfConduct);
        }

        return $query->get()->mapWithKeys(fn (InvestorDocument $document): array => [
            $document->getKey() => $document->title.' — '.$document->category->label(),
        ])->all();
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

        return [
            PublicationStatus::Draft->value => PublicationStatus::Draft->label(),
        ];
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH);
    }
}
