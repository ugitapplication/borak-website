<?php

namespace App\Filament\Resources\ProjectCategories\Pages;

use App\Filament\Resources\ProjectCategories\ProjectCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProjectCategory extends EditRecord
{
    protected static string $resource = ProjectCategoryResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (): bool => $this->getRecord()->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (): bool => ! $this->getRecord()->trashed()),
        ];
    }
}
