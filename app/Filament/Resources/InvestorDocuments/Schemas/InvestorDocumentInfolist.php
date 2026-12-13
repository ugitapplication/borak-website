<?php

namespace App\Filament\Resources\InvestorDocuments\Schemas;

use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvestorDocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(1)
                            ->columnSpan(2)
                            ->schema([
                                Section::make('Document')
                                    ->schema([
                                        TextEntry::make('title')
                                            ->columnSpanFull(),
                                        TextEntry::make('type.name')
                                            ->label('Document type')
                                            ->badge()
                                            ->placeholder('Uncategorised'),
                                        TextEntry::make('fiscal_year_start')
                                            ->label('Fiscal year')
                                            ->formatStateUsing(fn (InvestorDocument $record): ?string => $record->fiscalYearLabel())
                                            ->placeholder('Not set'),
                                        TextEntry::make('period_type')
                                            ->label('Period')
                                            ->formatStateUsing(fn (InvestorDocument $record): ?string => $record->periodDisplay())
                                            ->placeholder('Not set'),
                                        TextEntry::make('document_date')
                                            ->label('Document date')
                                            ->date(format: 'd M Y')
                                            ->placeholder('Not set'),
                                        TextEntry::make('summary')
                                            ->columnSpanFull()
                                            ->placeholder('No summary'),
                                    ])
                                    ->columns(2),
                                Section::make('Meeting details')
                                    ->description('Shown on the public AGM meeting table.')
                                    ->schema([
                                        TextEntry::make('meeting_no')
                                            ->label('Meeting no.')
                                            ->placeholder('Not set'),
                                        TextEntry::make('meeting_date')
                                            ->label('Meeting date')
                                            ->date(format: 'd M Y')
                                            ->placeholder('Not set'),
                                        TextEntry::make('noticeFile.original_name')
                                            ->label('Notice')
                                            ->placeholder('No notice attached')
                                            ->url(fn (InvestorDocument $record): ?string => $record->noticeFile === null
                                                ? null
                                                : $record->noticePreviewUrl())
                                            ->openUrlInNewTab(),
                                        TextEntry::make('login_process_url')
                                            ->label('Log-in process link')
                                            ->placeholder('No link')
                                            ->url(fn (InvestorDocument $record): ?string => $record->login_process_url)
                                            ->openUrlInNewTab()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->visible(fn (InvestorDocument $record): bool => $record->type?->hub === InvestorDocumentType::HUB_AGM),
                                Section::make('Approval & history')
                                    ->schema([
                                        TextEntry::make('approver.name')
                                            ->label('Approved by')
                                            ->placeholder('Not approved yet'),
                                        TextEntry::make('approved_at')
                                            ->label('Approved at')
                                            ->dateTime(format: 'd M Y, H:i', timezone: config('publishing.timezone'))
                                            ->placeholder('Not approved yet'),
                                        TextEntry::make('creator.name')
                                            ->label('Created by')
                                            ->placeholder('System'),
                                        TextEntry::make('updater.name')
                                            ->label('Last edited by')
                                            ->placeholder('System'),
                                    ])
                                    ->columns(2),
                            ]),
                        Grid::make(1)
                            ->columnSpan(1)
                            ->schema([
                                Section::make('File')
                                    ->schema([
                                        TextEntry::make('file.original_name')
                                            ->label('PDF file')
                                            ->placeholder('No file attached')
                                            ->url(fn (InvestorDocument $record): ?string => $record->file === null
                                                ? null
                                                : $record->adminDownloadUrl())
                                            ->openUrlInNewTab(),
                                        TextEntry::make('file_preview')
                                            ->label('Preview')
                                            ->state(fn (InvestorDocument $record): ?string => $record->file === null
                                                ? null
                                                : 'Open the PDF in a new tab')
                                            ->placeholder('No file attached')
                                            ->url(fn (InvestorDocument $record): ?string => $record->file === null
                                                ? null
                                                : $record->adminPreviewUrl())
                                            ->openUrlInNewTab(),
                                        TextEntry::make('file_type')
                                            ->label('File type')
                                            ->state(fn (InvestorDocument $record): ?string => $record->file === null
                                                ? null
                                                : strtoupper((string) $record->file->extension))
                                            ->placeholder('No file attached'),
                                        TextEntry::make('file_size')
                                            ->label('File size')
                                            ->state(fn (InvestorDocument $record): ?string => $record->file?->formattedSize())
                                            ->placeholder('No file attached'),
                                        TextEntry::make('file.created_at')
                                            ->label('File uploaded')
                                            ->dateTime(format: 'd M Y', timezone: config('publishing.timezone'))
                                            ->placeholder('No file attached'),
                                        TextEntry::make('is_gated')
                                            ->label('Access')
                                            ->badge()
                                            ->formatStateUsing(fn (bool $state): string => $state ? 'Sign-in required' : 'Public')
                                            ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                                    ]),
                                Section::make('Publishing')
                                    ->schema([
                                        TextEntry::make('publication_status')
                                            ->label('Status')
                                            ->badge()
                                            ->formatStateUsing(fn (PublicationStatus $state): string => $state->label()),
                                        TextEntry::make('published_at')
                                            ->label('Published at')
                                            ->dateTime(format: 'd M Y, H:i', timezone: config('publishing.timezone'))
                                            ->placeholder('Not published'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
