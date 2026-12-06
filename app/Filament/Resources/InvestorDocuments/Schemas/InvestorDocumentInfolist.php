<?php

namespace App\Filament\Resources\InvestorDocuments\Schemas;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvestorDocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Investor document')
                    ->schema([
                        TextEntry::make('title'),
                        TextEntry::make('category')
                            ->badge()
                            ->formatStateUsing(fn (InvestorDocumentCategory $state): string => $state->label()),
                        TextEntry::make('year')
                            ->placeholder('Not set'),
                        TextEntry::make('period_label')
                            ->label('Period')
                            ->placeholder('Not set'),
                        TextEntry::make('summary')
                            ->columnSpanFull()
                            ->placeholder('No summary'),
                        TextEntry::make('file.original_name')
                            ->label('Document file')
                            ->placeholder('No file attached')
                            ->url(fn (InvestorDocument $record): ?string => $record->file === null
                                ? null
                                : $record->downloadUrl())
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
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('No file attached'),
                        IconEntry::make('is_gated')
                            ->label('Sign-in required to download')
                            ->boolean(),
                        TextEntry::make('publication_status')
                            ->label('Publication')
                            ->badge()
                            ->formatStateUsing(fn (PublicationStatus $state): string => $state->label()),
                        TextEntry::make('published_at')
                            ->label('Published at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not published'),
                        TextEntry::make('approver.name')
                            ->label('Approved by')
                            ->placeholder('Not approved yet'),
                        TextEntry::make('approved_at')
                            ->label('Approved at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not approved yet'),
                        TextEntry::make('creator.name')
                            ->label('Created by')
                            ->placeholder('System'),
                        TextEntry::make('updater.name')
                            ->label('Updated by')
                            ->placeholder('System'),
                    ])
                    ->columns(2),
            ]);
    }
}
