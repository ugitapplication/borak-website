<?php

namespace App\Filament\Resources\CommitteeTypes\Concerns;

use App\Models\CommitteeType;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesTypeDeletion
{
    /**
     * Deleting a type that committees depend on (including soft-deleted
     * ones) would break their foreign key. Require reassigning or removing
     * those committees first, and say exactly what blocks the delete.
     */
    protected static function preventDeletingAReferencedType(
        DeleteAction $action,
        CommitteeType $record,
    ): void {
        $blocking = $record->committees()->withTrashed()->count();

        if ($blocking === 0) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('This type is in use')
            ->body('It is referenced by '.$blocking.' committee(s), including soft-deleted ones. Move those committees to another type first (or delete them), then delete this type.')
            ->send();

        $action->cancel();
    }
}
