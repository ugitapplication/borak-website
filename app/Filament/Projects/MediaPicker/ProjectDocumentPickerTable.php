<?php

namespace App\Filament\Projects\MediaPicker;

use App\Models\Media;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Table configuration for the project document picker (brochures and
 * documents).
 *
 * Only public PDFs are ever listed. The same constraint is re-applied
 * server-side on save.
 */
final class ProjectDocumentPickerTable
{
    /**
     * The only records the picker may ever expose.
     *
     * @return Builder<Media>
     */
    public static function query(): Builder
    {
        return Media::query()
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->where('mime_type', 'application/pdf')
            ->where('visibility', Media::VISIBILITY_PUBLIC);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->query(self::query())
            ->columns([
                TextColumn::make('title')
                    ->state(fn (Media $record): string => $record->title ?: $record->original_name)
                    ->description(fn (Media $record): ?string => $record->title ? $record->original_name : null)
                    ->searchable(['title', 'original_name', 'description'])
                    ->wrap(),
                TextColumn::make('size')
                    ->label('Size')
                    ->state(fn (Media $record): string => $record->formattedSize())
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->recordUrl(null)
            ->emptyStateHeading('No public PDFs')
            ->emptyStateDescription('Upload a public PDF to the Media Library to attach it to this project.');
    }
}
