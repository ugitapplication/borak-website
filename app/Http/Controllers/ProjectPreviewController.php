<?php

namespace App\Http\Controllers;

use App\Domain\Projects\Services\ConstructionProgressCalculator;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Support\Projects\ProjectAtAGlance;
use App\Support\Projects\ProjectLandmarks;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Projects\ProjectUnitTypes;
use App\Support\Seo\SeoService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ProjectPreviewController extends Controller
{
    /**
     * Authenticated preview for draft or scheduled projects. Renders the
     * public project page exactly as PublicProjectController::show() does,
     * except the publication scope is not applied — an editor must never
     * have to publish a project to see it. Drafts are never served without
     * authentication, and preview responses are noindex/no-store.
     */
    public function __invoke(Project $project, SeoService $seo): Response
    {
        Gate::authorize('view', $project);

        $project->load([
            'category',
            'coverReference.media',
            'beatReference.media',
            'galleryReferences.media',
            'floorPlanReferences.media',
            'brochureReferences.media',
            'documentReferences.media',
            'amenities' => static fn (BelongsToMany $query): BelongsToMany => $query->where('amenities.is_active', true),
            'amenities.customIconMedia',
        ]);

        $cover = $this->publicImages(collect([$project->coverReference]))->first();
        $gallery = $this->publicImages($project->galleryReferences);

        // Same beat rule as the public page: admin-chosen photo plus a
        // caption, or no beat at all.
        $beat = $this->publicImages(collect([$project->beatReference]))->first();
        $beatCaption = filled($project->beat_caption) ? trim((string) $project->beat_caption) : null;

        if ($beat === null || $beatCaption === null) {
            $beat = null;
            $beatCaption = null;
        }
        $floorPlans = $this->publicImages($project->floorPlanReferences);
        $floorPlanDocuments = $this->publicPdfs($project->floorPlanReferences);
        $brochures = $this->publicPdfs($project->brochureReferences);
        $documents = $this->publicPdfs($project->documentReferences);

        $relatedProjects = $project->category_id === null
            ? collect()
            : Project::query()
                ->published()
                ->where('category_id', $project->category_id)
                ->whereKeyNot($project->getKey())
                ->with(['category', 'coverReference.media'])
                ->ordered()
                ->limit(3)
                ->get();

        $report = app(ConstructionProgressCalculator::class)->resolve($project);

        $headers = [
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ];

        return response()->view('projects.show', [
            'project' => $project,
            'cover' => $cover,
            'beat' => $beat,
            'beatCaption' => $beatCaption,
            'gallery' => $gallery,
            'floorPlans' => $floorPlans,
            'floorPlanDocuments' => $floorPlanDocuments,
            'brochures' => $brochures,
            'documents' => $documents,
            'amenities' => $project->amenities,
            'atAGlance' => ProjectAtAGlance::forProject($project),
            'specifications' => ProjectSpecifications::forDisplay($project->specifications, ProjectAtAGlance::supersededSpecLabels($project)),
            'paymentPlan' => ProjectPaymentPlan::forDisplay($project->payment_plan),
            'unitTypes' => ProjectUnitTypes::withPlanMedia(ProjectUnitTypes::forDisplay($project->unit_types)),
            'landmarks' => ProjectLandmarks::forDisplay($project->landmarks),
            'relatedProjects' => $relatedProjects,
            'report' => $report,
            'heroOverlay' => $cover !== null,
            'seo' => $seo->forProject($project, $cover)->toArray(),
        ], 200, $headers);
    }

    /**
     * @param  Collection<int, MediaReference|null>  $references
     * @return Collection<int, Media>
     */
    private function publicImages(Collection $references): Collection
    {
        return $references
            ->map(static fn (?MediaReference $reference): ?Media => $reference?->media)
            ->filter(static fn (?Media $media): bool => $media instanceof Media
                && $media->isPublic()
                && $media->isImage())
            ->values();
    }

    /**
     * @param  Collection<int, MediaReference|null>  $references
     * @return Collection<int, Media>
     */
    private function publicPdfs(Collection $references): Collection
    {
        return $references
            ->map(static fn (?MediaReference $reference): ?Media => $reference?->media)
            ->filter(static fn (?Media $media): bool => $media instanceof Media
                && $media->isPublic()
                && $media->isDocument()
                && $media->mime_type === 'application/pdf')
            ->unique('id')
            ->values();
    }
}
