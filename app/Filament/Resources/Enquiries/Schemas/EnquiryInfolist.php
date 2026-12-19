<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Enums\EnquiryPurpose;
use App\Enums\EnquiryStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enquiry')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),
                        TextEntry::make('phone')
                            ->label('Phone'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->placeholder('Not given'),
                        TextEntry::make('purpose')
                            ->label('Purpose')
                            ->badge()
                            ->formatStateUsing(fn (EnquiryPurpose $state): string => $state->label()),
                        TextEntry::make('project.name')
                            ->label('Project')
                            ->placeholder('General enquiry'),
                        TextEntry::make('message')
                            ->label('Message')
                            ->columnSpanFull(),
                        TextEntry::make('source_page')
                            ->label('Page it came from')
                            ->placeholder('Not recorded'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (EnquiryStatus $state): string => $state->label())
                            ->color(fn (EnquiryStatus $state): string => match ($state) {
                                EnquiryStatus::New => 'warning',
                                EnquiryStatus::Contacted => 'info',
                                EnquiryStatus::Converted => 'success',
                                EnquiryStatus::Closed => 'gray',
                            }),
                    ])
                    ->columns(2),
                Section::make('Conversation')
                    ->description('The visitor\'s message and every reply sent from here, newest last.')
                    ->schema([
                        ViewEntry::make('conversation')
                            ->label('')
                            ->view('filament.resources.enquiries.infolists.conversation-entry')
                            ->columnSpanFull(),
                    ]),
                Section::make('Follow-up')
                    ->description('The admin inbox is the source of truth for every enquiry. If the sales email failed, the failure is shown here so the enquiry is still followed up.')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime(timezone: config('publishing.timezone')),
                        TextEntry::make('email_sent_at')
                            ->label('Sales email sent')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not sent'),
                        TextEntry::make('email_error')
                            ->label('Email problem')
                            ->placeholder('None — the sales email was sent, or no sales email is configured')
                            ->columnSpanFull(),
                        TextEntry::make('handler.name')
                            ->label('Handled by')
                            ->placeholder('Nobody yet'),
                        TextEntry::make('handled_at')
                            ->label('Handled at')
                            ->dateTime(timezone: config('publishing.timezone'))
                            ->placeholder('Not handled yet'),
                    ])
                    ->columns(2),
            ]);
    }
}
