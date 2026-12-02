<?php

namespace App\Filament\Resources\GovernanceContents\Schemas;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Models\GovernanceContent;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GovernanceContentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Governance page')
                    ->schema([
                        TextEntry::make('page')
                            ->label('Page')
                            ->formatStateUsing(fn (GovernanceContentPage $state): string => $state->label()),
                        TextEntry::make('statement')
                            ->label('Statement')
                            ->html()
                            ->getStateUsing(fn (GovernanceContent $record): string => $record->statementHtml())
                            ->placeholder('No statement yet')
                            ->columnSpanFull(),
                        TextEntry::make('topics')
                            ->label('Topics')
                            ->listWithLineBreaks()
                            ->getStateUsing(fn (GovernanceContent $record): array => array_map(
                                fn (array $topic): string => $topic['title'].(filled($topic['summary']) ? ' — '.$topic['summary'] : ''),
                                $record->topicsList(),
                            ))
                            ->placeholder('No topics yet')
                            ->columnSpanFull(),
                        TextEntry::make('framework_text')
                            ->label('Governance framework')
                            ->html()
                            ->getStateUsing(fn (GovernanceContent $record): string => $record->frameworkHtml())
                            ->placeholder('No framework text yet')
                            ->columnSpanFull(),
                        TextEntry::make('document.title')
                            ->label('Document to download')
                            ->placeholder('No document chosen'),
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
