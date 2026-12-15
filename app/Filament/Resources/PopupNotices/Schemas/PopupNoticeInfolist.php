<?php

namespace App\Filament\Resources\PopupNotices\Schemas;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Models\PopupNotice;
use App\Support\Media\MediaUrlResolver;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PopupNoticeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Popup notice')
                    ->schema([
                        TextEntry::make('title')
                            ->label('Title')
                            ->placeholder('No title — this notice shows only its content'),
                        TextEntry::make('label')
                            ->label('Label')
                            ->placeholder('No label'),
                        TextEntry::make('content_type')
                            ->label('Content type')
                            ->formatStateUsing(fn (PopupNoticeContentType $state): string => $state->label()),
                        TextEntry::make('body')
                            ->label('Notice text')
                            ->html()
                            ->getStateUsing(fn (PopupNotice $record): string => $record->bodyHtml())
                            ->placeholder('No text — this notice shows an image or a PDF')
                            ->columnSpanFull(),
                        TextEntry::make('image.title')
                            ->label('Image')
                            ->placeholder('No image chosen')
                            ->url(fn (PopupNotice $record): ?string => $record->image !== null
                                ? app(MediaUrlResolver::class)->absoluteUrl($record->image)
                                : null, shouldOpenInNewTab: true),
                        TextEntry::make('pdfFile.title')
                            ->label('PDF')
                            ->placeholder('No PDF attached')
                            ->url(fn (PopupNotice $record): ?string => $record->pdfFile !== null
                                ? $record->adminPreviewUrl()
                                : null, shouldOpenInNewTab: true),
                        TextEntry::make('link_label')
                            ->label('Button label')
                            ->placeholder('No button'),
                        TextEntry::make('link_url')
                            ->label('Button address')
                            ->placeholder('—')
                            ->url(fn (PopupNotice $record): ?string => $record->link_url, shouldOpenInNewTab: true),
                        TextEntry::make('show_on')
                            ->label('Show on')
                            ->formatStateUsing(fn (PopupNoticeShowOn $state): string => $state->label()),
                        TextEntry::make('starts_at')
                            ->label('Show from')
                            ->date('d M Y')
                            ->placeholder('No start date'),
                        TextEntry::make('ends_at')
                            ->label('Show until')
                            ->date('d M Y')
                            ->placeholder('No end date'),
                        TextEntry::make('is_active')
                            ->label('Active')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No'),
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
