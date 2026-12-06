<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Domain\Projects\Services\ProjectMediaUploadService;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\Projects\Concerns\PreparesProjectData;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\User;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;
use Throwable;

class CreateProject extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesProjectData;

    protected static string $resource = ProjectResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        [$slug, $projectStatus, $publicationStatus] = $this->normalizeSlugAndStatuses($data);

        $data['slug'] = $slug;
        $data['project_status'] = $projectStatus->value;
        $data['publication_status'] = $publicationStatus->value;

        $data = $this->normalizePublication($data);

        $data = $this->extractMediaSelections($data);
        $data = $this->extractAmenitySelections($data);
        $data = $this->extractProgressData($data);
        $data = $this->normalizeProjectInformation($data);

        $candidate = new Project($data);

        $this->guardPublicationTransition($actor, $candidate);

        $data['created_by'] = $actor->getKey();
        $data['updated_by'] = $actor->getKey();

        return $data;
    }

    /**
     * Create the Project and its media references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the Project insert back.
     *
     * Direct uploads are stored through MediaStorageService before the
     * transaction (the project row does not exist yet). If the transaction
     * fails, the newly created Media records and files are discarded, so a
     * failed save never leaves orphaned media behind.
     */
    protected function handleRecordCreation(array $data): Project
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $uploads = $this->storeProjectMediaUploads($actor);

        try {
            return DB::transaction(function () use ($data, $actor): Project {
                try {
                    /** @var Project $project */
                    $project = parent::handleRecordCreation($data);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                        throw ValidationException::withMessages([
                            'data.slug' => 'This slug is already in use. Please choose another.',
                        ]);
                    }

                    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'code')) {
                        throw ValidationException::withMessages([
                            'data.code' => 'This code is already in use. Please choose another.',
                        ]);
                    }

                    throw $e;
                }

                $this->syncProjectMedia($project);
                $this->syncProjectAmenities($project);
                $this->syncProjectProgress($project, $actor);

                app(ContentRevisionRecorder::class)->record($project, $actor, 'Initial version.', ContentRevision::ORIGIN_CREATE);

                if ($project->publication_status === PublicationStatus::Published
                    || $project->publication_status === PublicationStatus::Scheduled) {
                    app(ReviewIntegrity::class)->assertPublishable($project, 'data.content');
                }

                $this->recordPublicationEvent($project, null, null, $actor);

                return $project;
            });
        } catch (Throwable $exception) {
            app(ProjectMediaUploadService::class)->discard($uploads['media']);

            throw $exception;
        }
    }
}
