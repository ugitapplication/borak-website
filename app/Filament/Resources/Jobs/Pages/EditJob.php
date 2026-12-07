<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Support\Permissions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJob extends EditRecord
{
    protected static string $resource = JobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * The Published toggle is disabled in the form for actors
     * without jobs.publish, but a crafted request could still carry
     * the value — keep the record exactly as published as it is, so
     * an actor without the permission can edit the copy but never
     * change its published state.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! auth()->user()?->can(Permissions::JOBS_PUBLISH)) {
            $data['is_published'] = $this->record->is_published;
        }

        return $data;
    }
}
