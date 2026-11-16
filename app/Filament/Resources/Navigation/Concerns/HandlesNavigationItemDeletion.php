<?php

namespace App\Filament\Resources\Navigation\Concerns;

use App\Models\NavigationItem;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

trait HandlesNavigationItemDeletion
{
    /**
     * Deleting a parent would silently promote its children to top level.
     * Require the structure to be resolved deliberately instead.
     */
    protected static function preventDeletingNavigationItemWithChildren(
        DeleteAction $action,
        NavigationItem $record,
    ): void {
        if (! $record->children()->exists()) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('Move or delete submenu items first')
            ->body('This item still has children. Move them to another parent or delete them, then delete this item.')
            ->send();

        $action->cancel();
    }
}
