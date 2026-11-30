<?php

namespace App\Filament\Resources\People\Schemas;

use App\Enums\PublicationStatus;
use App\Models\Person;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PersonInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leadership record')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('slug')
                            ->label('Page address (slug)')
                            ->placeholder('Not set'),
                        TextEntry::make('position_title')
                            ->label('Position'),
                        TextEntry::make('credentials')
                            ->label('Credentials')
                            ->placeholder('Not set'),
                        TextEntry::make('representing')
                            ->label('Representing')
                            ->placeholder('Not set'),
                        RepeatableEntry::make('groups')
                            ->label('Teams & memberships')
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Team'),
                                TextEntry::make('pivot.designation')
                                    ->label('Designation in this team')
                                    ->placeholder('Same as Position'),
                                TextEntry::make('pivot.is_primary')
                                    ->label('Primary')
                                    ->badge()
                                    ->formatStateUsing(fn (mixed $state): string => $state ? 'Primary' : '—'),
                                TextEntry::make('pivot.display_order')
                                    ->label('Order'),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->placeholder('No teams'),
                        RepeatableEntry::make('committees')
                            ->label('Committees')
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Committee'),
                                TextEntry::make('pivot.role')
                                    ->label('Role')
                                    ->placeholder('Member'),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->placeholder('No committees'),
                        TextEntry::make('appointed_on')
                            ->label('Appointed on')
                            ->date()
                            ->placeholder('Not set'),
                        TextEntry::make('publication_status')
                            ->label('Publication')
                            ->badge()
                            ->formatStateUsing(fn (PublicationStatus $state): string => $state->label()),
                        TextEntry::make('display_order')
                            ->label('Order'),
                        TextEntry::make('published_at')
                            ->label('Published at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not published'),
                        TextEntry::make('bio')
                            ->columnSpanFull()
                            ->placeholder('No biography'),
                        TextEntry::make('other_appointments')
                            ->label('Other current appointments')
                            ->columnSpanFull()
                            ->placeholder('No other appointments'),
                        TextEntry::make('quote')
                            ->label('Pull-quote')
                            ->columnSpanFull()
                            ->placeholder('No pull-quote'),
                        TextEntry::make('message')
                            ->columnSpanFull()
                            ->placeholder('No message'),
                        ImageEntry::make('photo')
                            ->label('Portrait')
                            ->getStateUsing(fn (Person $record): ?string => $record->photoUrl('thumb', absolute: true))
                            ->columnSpanFull(),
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
