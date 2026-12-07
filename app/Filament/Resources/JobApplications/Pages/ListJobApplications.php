<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use Filament\Resources\Pages\ListRecords;

// No create action: applications arrive from the public site,
// never from the admin.
class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;
}
