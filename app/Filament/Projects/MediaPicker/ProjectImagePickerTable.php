<?php

namespace App\Filament\Projects\MediaPicker;

use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Table configuration for the project image picker.
 *
 * The same public-images-only constraint is re-applied server-side when a
 * save re-resolves the submitted IDs, so a crafted request cannot attach a
 * private file or a document to a public project role.
 */
final class ProjectImagePickerTable
{
    /**
     * The only records the picker may ever expose.
     *
     * @return Builder<Media>
     */
    public static function query(): Builder
    {
        return Media::query()
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->query(self::query())
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Preview')
                    ->state(fn (Media $record): string => app(MediaUrlResolver::class)->absoluteUrl($record, 'thumb'))
                    ->square(),
                TextColumn::make('title')
                    ->state(fn (Media $record): string => $record->title ?: $record->original_name)
                    ->description(fn (Media $record): ?string => $record->title ? $record->original_name : null)
                    ->searchable(['title', 'original_name', 'alt_text'])
                    ->wrap(),
                TextColumn::make('dimensions')
                    ->label('Dimensions')
                    ->state(fn (Media $record): string => ($record->width && $record->height)
                        ? $record->width.' × '.$record->height
                        : '—')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->recordUrl(null)
            ->emptyStateHeading('No public images')
            ->emptyStateDescription('Upload an image to the Media Library and mark it public to attach it to this project.');
    }
}
