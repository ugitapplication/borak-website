<?php

namespace App\Filament\Resources\ProjectCategories\Concerns;

use App\Models\ProjectCategory;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesCategoryDeletion
{
    /**
     * Deleting a category that projects depend on (including soft-deleted
     * ones) would break their foreign key. Require reassigning or removing
     * those projects first, and say exactly what blocks the delete.
     */
    protected static function preventDeletingAReferencedCategory(
        DeleteAction $action,
        ProjectCategory $record,
    ): void {
        $blocking = $record->projects()->withTrashed()->count();

        if ($blocking === 0) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('This category is in use')
            ->body('It is referenced by '.$blocking.' project(s), including soft-deleted ones. Move those projects to another category first (or delete them), then delete this category.')
            ->send();

        $action->cancel();
    }
}
