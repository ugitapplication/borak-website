<?php

namespace App\Filament\Resources\Media\Tables;

use App\Filament\Resources\Media\Concerns\DeletesMedia;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaUrlResolver;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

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
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('delete')
                        ->label('Delete')
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('The selected files and their variants will be removed from storage. Referenced files are skipped and kept.')
                        ->action(function (Collection $records): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('delete', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    app(MediaStorageService::class)->delete($record);

                                    $deleted++;
                                } catch (MediaInUseException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification(
                                verb: 'Deleted',
                                done: $deleted,
                                skipped: $skipped,
                                skippedReason: 'still referenced or you cannot delete them',
                            );
                        }),
                    BulkAction::make('change_visibility')
                        ->label('Change visibility')
                        ->icon(Heroicon::OutlinedEye)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('The selected files will be moved between the public and private storage. Referenced files are skipped and keep their current visibility.')
                        ->schema([
                            Select::make('visibility')
                                ->label('Visibility')
                                ->options([
                                    Media::VISIBILITY_PUBLIC => 'Public',
                                    Media::VISIBILITY_PRIVATE => 'Private',
                                ])
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $visibility = $data['visibility'];

                            $changed = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('update', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    app(MediaStorageService::class)->setVisibility($record, $visibility);

                                    $changed++;
                                } catch (MediaInUseException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification(
                                verb: 'Visibility changed',
                                done: $changed,
                                skipped: $skipped,
                                skippedReason: 'still referenced or you cannot edit them',
                            );
                        }),
                ]),
            ]);
    }

    /**
     * Count reporting for bulk actions, mirroring the People table: a
     * success title with the done count, the skipped count in the body,
     * and a danger notification when nothing was done at all.
     */
    private static function sendBulkResultNotification(string $verb, int $done, int $skipped, string $skippedReason): void
    {
        if ($done === 0) {
            Notification::make()
                ->danger()
                ->title('Nothing '.strtolower($verb))
                ->body("{$skipped} record(s) skipped — {$skippedReason}.")
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("{$verb} {$done} ".($done === 1 ? 'record' : 'records'))
            ->body($skipped > 0 ? "{$skipped} record(s) skipped — {$skippedReason}." : null)
            ->send();
    }
}
