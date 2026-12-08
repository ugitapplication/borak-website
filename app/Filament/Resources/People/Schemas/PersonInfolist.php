<?php

namespace App\Filament\Resources\People\Schemas;

use App\Enums\PublicationStatus;
use App\Models\Person;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class PersonInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leadership record')
                    ->schema([
                        Group::make()
                            ->schema([
                                ImageEntry::make('photo')
                                    ->label('Portrait')
                                    ->getStateUsing(fn (Person $record): ?string => $record->photoUrl('thumb', absolute: true))
                                    ->circular()
                                    ->imageSize(144)
                                    ->placeholder('No portrait yet'),
                                Group::make()
                                    ->schema([
                                        TextEntry::make('name')
                                            ->hiddenLabel()
                                            ->formatStateUsing(fn (Person $record): string => $record->displayName())
                                            ->size(TextSize::Large)
                                            ->weight(FontWeight::Bold),
                                        TextEntry::make('position_title')
                                            ->label('Position'),
                                        TextEntry::make('primary_team')
                                            ->label('Primary team')
                                            ->badge()
                                            ->getStateUsing(fn (Person $record): ?string => $record->primaryGroup()?->name)
                                            ->placeholder('No team'),
                                        TextEntry::make('publication_status')
                                            ->label('Publication')
                                            ->badge()
                                            ->formatStateUsing(fn (PublicationStatus $state): string => $state->label())
                                            ->color(fn (PublicationStatus $state): string => match ($state) {
                                                PublicationStatus::Published => 'success',
                                                PublicationStatus::Scheduled => 'warning',
                                                PublicationStatus::Changed => 'warning',
                                                PublicationStatus::Draft => 'gray',
                                            }),
                                    ])
                                    ->columns(2)
                                    ->columnSpan(3),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('Identity')
                    ->schema([
                        TextEntry::make('slug')
                            ->label('Public URL')
                            ->formatStateUsing(fn (Person $record): string => $record->publicUrl())
                            ->copyable(),
                        TextEntry::make('credentials')
                            ->label('Credentials')
                            ->placeholder('Not set'),
                        TextEntry::make('representing')
                            ->label('Representing')
                            ->placeholder('Not set'),
                        TextEntry::make('appointed_on')
                            ->label('Appointed on')
                            ->date()
                            ->placeholder('Not set'),
                    ])
                    ->columns(2),
                Section::make('Teams & committees')
                    ->schema([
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
                    ]),
                Section::make('Content')
                    ->schema([
                        TextEntry::make('bio')
                            ->label('Biography')
                            ->html()
                            ->formatStateUsing(fn (Person $record): string => self::richTextOrEmptyNote($record->bio, $record->bioHtml(), 'No biography yet'))
                            ->placeholder('No biography yet')
                            ->columnSpanFull(),
                        TextEntry::make('other_appointments')
                            ->label('Other current appointments')
                            ->columnSpanFull()
                            ->placeholder('No other appointments'),
                        TextEntry::make('quote')
                            ->label('Pull-quote')
                            ->columnSpanFull()
                            ->placeholder('No pull-quote'),
                        TextEntry::make('message')
                            ->label('Message')
                            ->html()
                            ->formatStateUsing(fn (Person $record): string => self::richTextOrEmptyNote($record->message, $record->messageHtml(), 'No message yet'))
                            ->placeholder('No message yet')
                            ->columnSpanFull(),
                    ]),
                Section::make('Publication')
                    ->schema([
                        TextEntry::make('display_order')
                            ->label('Order'),
                        TextEntry::make('published_at')
                            ->label('Published at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not published'),
                    ])
                    ->columns(2),
                Section::make('Audit')
                    ->schema([
                        TextEntry::make('creator.name')
                            ->label('Created by')
                            ->placeholder('System'),
                        TextEntry::make('updater.name')
                            ->label('Last updated by')
                            ->placeholder('System'),
                        TextEntry::make('created_at')
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->dateTime(),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }

    /**
     * Render stored rich text, or a muted note when it carries no
     * readable text. The emptiness check strips tags from the stored
     * value, not from the rendered HTML: a biography stored as an
     * empty RichEditor paragraph ("<p></p>") has no text in it and
     * must read as empty, not as a blank paragraph.
     */
    private static function richTextOrEmptyNote(?string $stored, string $rendered, string $emptyNote): string
    {
        if (trim(strip_tags((string) $stored)) !== '') {
            return $rendered;
        }

        return '<span class="text-gray-500">'.$emptyNote.'</span>';
    }
}
