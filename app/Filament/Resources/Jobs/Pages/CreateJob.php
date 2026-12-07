<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Support\Permissions;
use Filament\Resources\Pages\CreateRecord;

class CreateJob extends CreateRecord
{
    protected static string $resource = JobResource::class;

    /**
     * The Published toggle is disabled in the form for actors
     * without jobs.publish, but a crafted request could still carry
     * the value — force it here so a role can never be published
     * by someone who does not hold the permission.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! auth()->user()?->can(Permissions::JOBS_PUBLISH)) {
            $data['is_published'] = false;
        }

        return $data;
    }
}
