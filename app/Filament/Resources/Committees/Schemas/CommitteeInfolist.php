<?php

namespace App\Filament\Resources\Committees\Schemas;

use App\Enums\CommitteeType;
use App\Enums\PublicationStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CommitteeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Committee')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('slug')
                            ->label('Web address'),
                        TextEntry::make('type')
                            ->badge()
                            ->formatStateUsing(fn (CommitteeType $state): string => $state->label()),
                        TextEntry::make('display_order')
                            ->label('Order'),
                        TextEntry::make('charter')
                            ->columnSpanFull()
                            ->placeholder('No charter'),
                        TextEntry::make('chair.name')
                            ->label('Chair')
                            ->placeholder('Not set'),
                        TextEntry::make('members.name')
                            ->label('Members')
                            ->listWithLineBreaks()
                            ->placeholder('No members yet'),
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
