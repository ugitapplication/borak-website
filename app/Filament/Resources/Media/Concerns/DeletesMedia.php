<?php

namespace App\Filament\Resources\Media\Concerns;

use App\Models\Media;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaStorageService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Shared "delete media" action. All deletion flows funnel into the central
 * storage service, which enforces reference protection server-side and
 * removes the original and every generated variant when permitted.
 */
trait DeletesMedia
{
    public static function mediaDeleteAction(): Action
    {
        return Action::make('media_delete')
            ->label('Delete')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Delete media')
            ->modalDescription('The file and its variants will be removed from storage. This cannot be undone.')
            ->modalSubmitActionLabel('Delete')
            ->authorize('delete')
            ->action(function (Media $record): void {
                try {
                    app(MediaStorageService::class)->delete($record);

                    Notification::make()
                        ->success()
                        ->title('Media deleted')
                        ->send();
                } catch (MediaInUseException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Media is still referenced')
                        ->body('It cannot be deleted because it is used by: '.implode('; ', $e->toArray()))
                        ->persistent()
                        ->send();
                }
            });
    }
}
