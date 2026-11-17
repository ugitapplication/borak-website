<?php

namespace App\Filament\Resources\Media\Tables;

use App\Filament\Resources\Media\Concerns\DeletesMedia;
use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MediaTable
{
    use DeletesMedia;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Preview')
                    ->state(fn (Media $record): ?string => $record->isImage() && $record->isPublic()
                        ? app(MediaUrlResolver::class)->absoluteUrl($record, 'thumb')
                        : null)
                    ->placeholder(fn (Media $record): string => $record->isImage() ? 'Private' : 'PDF')
                    ->square(),
                TextColumn::make('title')
                    ->description(fn (Media $record): string => $record->original_name)
                    ->searchable(['title', 'original_name', 'alt_text'])
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->icon(fn (Media $record): Heroicon => $record->isImage()
                        ? Heroicon::OutlinedPhoto
                        : Heroicon::OutlinedDocumentText)
                    ->color(fn (Media $record): string => $record->isImage() ? 'info' : 'warning'),
                TextColumn::make('visibility')
                    ->badge()
                    ->color(fn (Media $record): string => $record->isPublic() ? 'success' : 'gray')
                    ->formatStateUsing(fn (Media $record): string => $record->isPublic() ? 'Public' : 'Private')
                    ->sortable(),
                TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn (Media $record): string => $record->formattedSize())
                    ->sortable(),
                TextColumn::make('dimensions')
                    ->label('Dimensions')
                    ->state(fn (Media $record): string => ($record->width && $record->height)
                        ? $record->width.' × '.$record->height
                        : '—')
                    ->toggleable(),
                TextColumn::make('references_count')
                    ->label('References')
                    ->badge()
                    ->color(fn (Media $record): string => $record->references_count > 0 ? 'warning' : 'gray')
                    ->sortable(),
                TextColumn::make('uploader.name')
                    ->label('Uploaded by')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options([
                        'image' => 'Images',
                        'document' => 'Documents',
                    ]),
                SelectFilter::make('visibility')
                    ->options([
                        'public' => 'Public',
                        'private' => 'Private',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update'),
                static::mediaDeleteAction(),
            ]);
    }
}
