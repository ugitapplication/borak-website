<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Concerns;

use App\Models\InvestorDocumentType;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesTypeDeletion
{
    /**
     * Deleting a type that documents depend on (including soft-deleted
     * ones) would break their foreign key. Require reassigning or removing
     * those documents first, and say exactly what blocks the delete.
     */
    protected static function preventDeletingAReferencedType(
        DeleteAction $action,
        InvestorDocumentType $record,
    ): void {
        $blocking = $record->documents()->withTrashed()->count();

        if ($blocking === 0) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('This type is in use')
            ->body('It is referenced by '.$blocking.' document(s), including soft-deleted ones. Move those documents to another type first (or delete them), then delete this type.')
            ->send();

        $action->cancel();
    }
}
