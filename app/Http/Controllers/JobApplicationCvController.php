<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a job application CV to the admin.
 *
 * The CV lives on the private local disk, so there is no public URL
 * for it — the only way to reach it is this route, gated by the
 * job_applications.view permission. A visitor who guesses the path
 * gets nothing.
 */
class JobApplicationCvController extends Controller
{
    public function __invoke(JobApplication $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        abort_unless(Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->download($application->cv_path, $application->cvDownloadName());
    }
}
