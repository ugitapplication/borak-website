<?php

namespace App\Filament\Resources\Amenities\Concerns;

use App\Models\Amenity;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesAmenityDeletion
{
    /**
     * An amenity referenced by any project (including soft-deleted ones) is
     * never removed, because the pivot would break a later restore or hard
     * delete. The pivot's restrictOnDelete constraint is the last line of
     * defence; this guard gives the administrator an actionable message.
     */
    protected static function preventDeletingAReferencedAmenity(
        DeleteAction $action,
        Amenity $record,
    ): void {
        $blocking = $record->projects()->withTrashed()->count();

        if ($blocking === 0) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('This amenity is in use')
            ->body('It is assigned to '.$blocking.' project(s), including soft-deleted ones. Remove it from those projects first, then delete it.')
            ->send();

        $action->cancel();
    }
}
