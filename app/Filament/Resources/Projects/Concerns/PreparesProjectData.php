<?php

namespace App\Filament\Resources\Projects\Concerns;

use App\Domain\Projects\Services\ProjectMediaSynchronizer;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Projects\ProjectMediaReferenceExtractor;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait PreparesProjectData
{
    /**
     * Media selections are consumed inside handleRecordCreation/Update, after
     * the project row exists, so media can be synchronized atomically with
     * it. Indexed by form field.
     *
     * @var array<string, mixed>
     */
    private array $projectMediaSelections = [];

    /**
     * Normalise the slug and enum fields coming from the form.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: ProjectStatus, 2: PublicationStatus}
     */
    protected function normalizeSlugAndStatuses(array $data): array
    {
        $slug = Str::slug((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Str::slug((string) ($data['name'] ?? ''));
        }

        if ($slug === '') {
            throw ValidationException::withMessages([
                'data.slug' => 'Enter a valid slug containing letters or numbers.',
            ]);
        }

        return [
            $slug,
            ProjectStatus::fromInput($data['project_status'] ?? null, ProjectStatus::Upcoming),
            PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft),
        ];
    }

    /**
     * Stash the media selections out of the column payload (they are not
     * columns) so the parent record write never sees them.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractMediaSelections(array $data): array
    {
        foreach (Project::mediaFields() as $field) {
            $this->projectMediaSelections[$field] = $data[$field] ?? null;
            unset($data[$field]);
        }

        return $data;
    }

    /**
     * Prefill media selections on the edit form from the project's stored
     * references.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillMediaSelections(array $data, Project $project): array
    {
        $coverReference = $project->coverReference;

        $data['cover'] = $coverReference ? (string) $coverReference->media_id : null;

        foreach ([
            Project::MEDIA_FIELD_GALLERY => $project->galleryReferences(),
            Project::MEDIA_FIELD_FLOOR_PLANS => $project->floorPlanReferences(),
        ] as $field => $query) {
            $data[$field] = $query->pluck('media_id')
                ->map(static fn (mixed $id): array => ['media_id' => (string) $id])
                ->all();
        }

        foreach ([
            Project::MEDIA_FIELD_BROCHURES => $project->brochureReferences(),
            Project::MEDIA_FIELD_DOCUMENTS => $project->documentReferences(),
        ] as $field => $query) {
            $data[$field] = $query->pluck('media_id')
                ->map(static fn (mixed $id): string => (string) $id)
                ->all();
        }

        return $data;
    }

    /**
     * Enforce the publishing lifecycle on the server, independently of the
     * Filament action visibility.
     */
    protected function guardPublicationTransition(User $actor, Project $candidate, ?Project $original = null): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = $candidate->publication_status === PublicationStatus::Published;

        if ($willBePublished && ! $wasPublished) {
            abort_unless($actor->can(Permissions::PROJECTS_PUBLISH), 403);

            if (blank($candidate->short_description)) {
                throw ValidationException::withMessages([
                    'data.short_description' => 'Add a short description before publishing.',
                ]);
            }
        }

        if ($wasPublished && ! $willBePublished) {
            abort_unless($actor->can(Permissions::PROJECTS_PUBLISH), 403);
        }
    }

    /**
     * Replace the project's media references atomically with the project
     * write, including the embedded description images extracted from the
     * stored rich text.
     *
     * Must run inside the same database transaction as the project write so a
     * rejected or failed reference update rolls the project change back.
     */
    protected function syncProjectMedia(Project $project): void
    {
        $selections = $this->projectMediaSelections;

        unset($selections[Project::MEDIA_FIELD_DESCRIPTION]);

        $html = (string) $project->detailed_description;

        $selections[Project::MEDIA_FIELD_DESCRIPTION] = $html === ''
            ? []
            : app(ProjectMediaReferenceExtractor::class)->extract($html);

        app(ProjectMediaSynchronizer::class)->sync($project, $selections);
    }
}
