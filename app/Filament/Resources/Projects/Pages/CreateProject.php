<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\Concerns\PreparesProjectData;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;

class CreateProject extends CreateRecord
{
    use PreparesProjectData;

    protected static string $resource = ProjectResource::class;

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

        $data = $this->extractMediaSelections($data);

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
     */
    protected function handleRecordCreation(array $data): Project
    {
        return DB::transaction(function () use ($data): Project {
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

            return $project;
        });
    }
}
