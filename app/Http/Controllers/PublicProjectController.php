<?php

namespace App\Http\Controllers;

use App\Domain\Projects\Services\ConstructionProgressCalculator;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Projects\ProjectAtAGlance;
use App\Support\Projects\ProjectFilterService;
use App\Support\Projects\ProjectLandmarks;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Projects\ProjectUnitTypes;
use App\Support\Seo\SeoService;
use App\Support\Settings\SettingsService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicProjectController extends Controller
{
    public function index(Request $request, ProjectFilterService $filters, SeoService $seo): View|Response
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

        $activeFilters = [
            'category' => $request->query('category'),
            'location' => $request->query('location'),
            'size' => $request->query('size'),
            'status' => $request->query('status'),
            'search' => $request->query('search'),
            'sort' => $request->query('sort', ProjectFilterService::SORT_NEWEST),
        ];

        $hasActiveFilters = collect($activeFilters)
            ->except('sort')
            ->filter(fn ($value) => filled($value))
            ->isNotEmpty();

        // Active filters as removable chips: each chip links to this
        // same view with only its own parameter dropped, so a
        // visitor can peel filters off one at a time.
        $chipLabels = array_filter([
            'search' => filled($activeFilters['search']) ? '“'.$activeFilters['search'].'”' : null,
            'category' => filled($activeFilters['category']) ? $categories->firstWhere('slug', $activeFilters['category'])?->name : null,
            'location' => $activeFilters['location'],
            'size' => filled($activeFilters['size']) ? (ProjectFilterService::sizeOptions()[$activeFilters['size']] ?? null) : null,
            'status' => filled($activeFilters['status']) ? (ProjectFilterService::statusOptions()[$activeFilters['status']] ?? null) : null,
        ], fn ($label) => filled($label));

        $chips = collect($chipLabels)->map(function ($label, $key) use ($activeFilters) {
            $query = collect($activeFilters)
                ->except([$key, 'sort'])
                ->filter(fn ($value) => filled($value))
                ->all();

            if (filled($activeFilters['sort']) && $activeFilters['sort'] !== ProjectFilterService::SORT_NEWEST) {
                $query['sort'] = $activeFilters['sort'];
            }

            return ['label' => $label, 'url' => route('projects.index', $query)];
        });

        // Instant filtering: the page's script asks for the same URL
        // with this header and swaps in only the results fragment.
        // The address, the SEO and the no-JavaScript path are
        // untouched — the full page below is what crawlers and
        // direct visits still get.
        if ($request->header('X-Projects-Fragment')) {
            return response()->view('projects.partials.results', [
                'projects' => $projects,
                'activeCategory' => $activeCategory,
                'hasActiveFilters' => $hasActiveFilters,
                'chips' => $chips,
            ])->header('X-Result-Count', (string) $projects->total())
                ->header('X-Filter-Count', (string) $chips->count());
        }

        $heroImage = $this->heroImage($activeCategory);

        return view('projects.index', [
            'projects' => $projects,
            'categories' => $categories,
            'locations' => $filters->locations(),
            'activeCategory' => $activeCategory,
            'heroImage' => $heroImage,
            // The listing opens with a photographic hero like the
            // About and Contact pages, so the header overlays it
            // whenever a published project cover can carry the hero.
            'heroOverlay' => $heroImage !== null,
            'activeFilters' => $activeFilters,
            'hasActiveFilters' => $hasActiveFilters,
            'chips' => $chips,
            'sizeOptions' => ProjectFilterService::sizeOptions(),
            'statusOptions' => ProjectFilterService::statusOptions(),
            'sortOptions' => ProjectFilterService::sortOptions(),
            'seo' => $seo->forProjectList($activeCategory, $projects->items())->toArray(),
        ]);
    }

    /**
     * The hero photograph for the listing: the cover of the first
     * featured published project (or the first published one with a
     * cover), scoped to the active category when one is selected.
     * Null when no published project carries a public cover — the
     * hero then renders on deep navy and the solid header stays.
     */
    private function heroImage(?ProjectCategory $category): ?Media
    {
        $project = Project::query()
            ->published()
            ->when($category, fn ($query) => $query->where('category_id', $category->getKey()))
            ->with('coverReference.media')
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->limit(12)
            ->get()
            ->first(fn (Project $candidate): bool => $candidate->coverReference?->media instanceof Media
                && $candidate->coverReference->media->isPublic()
                && $candidate->coverReference->media->isImage());

        return $project?->coverReference?->media;
    }

    public function show(string $slug, SeoService $seo): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'category',
                'coverReference.media',
                'beatReference.media',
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

        // The feature photo (beat) is admin-chosen and only renders with
        // a caption: an uncaptioned photo is hidden rather than shown
        // full-bleed. It never falls back to a gallery image.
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

        // Prev/next neighbours in list order (display order, then id),
        // the same peer pattern as the leadership detail pager: the
        // neighbours are the published projects before and after this
        // one in the order the list page shows them.
        $previous = null;
        $next = null;
        $peers = Project::query()->published()->ordered()->get();
        $position = $peers->search(fn (Project $peer): bool => $peer->is($project));

        if ($position !== false) {
            $previous = $peers->get($position - 1);
            $next = $peers->get($position + 1);
        }

        $unitTypes = ProjectUnitTypes::withPlanMedia(ProjectUnitTypes::forDisplay($project->unit_types));

        return view('projects.show', [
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
            'unitTypes' => $unitTypes,
            'landmarks' => ProjectLandmarks::forDisplay($project->landmarks),
            'relatedProjects' => $relatedProjects,
            'previous' => $previous,
            'next' => $next,
            'report' => $report,
            'heroOverlay' => $cover !== null,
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

        $cover = $this->publicImages(collect([$project->coverReference]))->first();

        return view('projects.construction-progress', [
            'project' => $project,
            'report' => $report,
            'cover' => $cover,
            'heroOverlay' => $cover !== null,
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
