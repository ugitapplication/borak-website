<?php

namespace App\Http\Controllers;

use App\Domain\Projects\Services\ConstructionProgressCalculator;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Support\Projects\ProjectAtAGlance;
use App\Support\Projects\ProjectFilterService;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicProjectController extends Controller
{
    public function index(Request $request, ProjectFilterService $filters, SeoService $seo): View
    {
        $categories = $filters->categories();

        $activeCategory = null;

        if ($request->filled('category')) {
            $activeCategory = $categories->firstWhere('slug', (string) $request->query('category'));

            // Categories without published projects are never exposed, so a
            // guessed slug is indistinguishable from a missing one.
            abort_if($activeCategory === null, 404);
        }

        // A location with no published projects is treated like a
        // category with none: it 404s, so a guessed value is
        // indistinguishable from a missing one. Unknown size, status and
        // sort values are simply ignored by the filter service.
        if ($request->filled('location')
            && ! $filters->locations()->contains((string) $request->query('location'))) {
            abort(404);
        }

        $projects = $filters->apply($request, Project::query())
            ->paginate(12)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'categories' => $categories,
            'locations' => $filters->locations(),
            'activeCategory' => $activeCategory,
            'activeFilters' => [
                'category' => $request->query('category'),
                'location' => $request->query('location'),
                'size' => $request->query('size'),
                'status' => $request->query('status'),
                'search' => $request->query('search'),
                'sort' => $request->query('sort', ProjectFilterService::SORT_NEWEST),
            ],
            'sizeOptions' => ProjectFilterService::sizeOptions(),
            'statusOptions' => ProjectFilterService::statusOptions(),
            'sortOptions' => ProjectFilterService::sortOptions(),
            'seo' => $seo->forProjectList($activeCategory)->toArray(),
        ]);
    }

    public function show(string $slug, SeoService $seo): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'category',
                'coverReference.media',
                'galleryReferences.media',
                'floorPlanReferences.media',
                'brochureReferences.media',
                'documentReferences.media',
                'amenities' => static fn (BelongsToMany $query): BelongsToMany => $query->where('amenities.is_active', true),
                'amenities.customIconMedia',
            ])
            ->firstOrFail();

        $cover = $this->publicImages(collect([$project->coverReference]))->first();
        $gallery = $this->publicImages($project->galleryReferences);
        $floorPlans = $this->publicImages($project->floorPlanReferences);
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

        return view('projects.show', [
            'project' => $project,
            'cover' => $cover,
            'gallery' => $gallery,
            'floorPlans' => $floorPlans,
            'brochures' => $brochures,
            'documents' => $documents,
            'amenities' => $project->amenities,
            'atAGlance' => ProjectAtAGlance::forProject($project),
            'specifications' => ProjectSpecifications::forDisplay($project->specifications),
            'relatedProjects' => $relatedProjects,
            'report' => $report,
            'seo' => $seo->forProject($project, $cover)->toArray(),
        ]);
    }

    /**
     * Detailed construction progress breakdown for a published project.
     *
     * Shares the same availability rule as the project detail summary
     * (ConstructionProgressCalculator::resolve). Only a project with valid,
     * publicly displayable progress is reachable here; drafts, scheduled,
     * deleted, unknown projects and projects without a valid report all 404.
     */
    public function constructionProgress(string $slug, SeoService $seo): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'coverReference.media'])
            ->firstOrFail();

        $report = app(ConstructionProgressCalculator::class)->resolve($project);

        abort_if($report === null, 404);

        return view('projects.construction-progress', [
            'project' => $project,
            'report' => $report,
            'seo' => $seo->simple(
                'Construction progress — '.$project->name.' — '.app(SettingsService::class)->companyName(),
                $project->seoDescription(),
                route('projects.construction-progress', ['slug' => $project->slug]),
                'article',
                [
                    ['name' => 'Projects', 'item' => route('projects.index')],
                    ['name' => $project->name, 'item' => $project->publicUrl()],
                    ['name' => 'Construction progress', 'item' => route('projects.construction-progress', ['slug' => $project->slug])],
                ],
            )->toArray(),
        ]);
    }

    /**
     * Every referenced media row is re-checked at render time: only live,
     * public images may reach the page, whatever the stored reference says.
     *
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
