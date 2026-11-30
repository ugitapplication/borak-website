<?php

namespace App\Filament\Resources\LeadershipGroups\Concerns;

use App\Models\LeadershipGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesGroupDeletion
{
    /**
     * Deleting a group that people depend on (including soft-deleted ones)
     * would break their foreign key. Require reassigning or removing those
     * people first, and say exactly what blocks the delete.
     */
    protected static function preventDeletingAReferencedGroup(
        DeleteAction $action,
        LeadershipGroup $record,
    ): void {
        $blocking = $record->people()->withTrashed()->count();

        if ($blocking === 0) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('This group is in use')
            ->body('It is referenced by '.$blocking.' leadership record(s), including soft-deleted ones. Move those people to another group first (or delete them), then delete this group.')
            ->send();

        $action->cancel();
    }
}
