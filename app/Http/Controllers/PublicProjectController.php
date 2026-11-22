<?php

namespace App\Http\Controllers;

use App\Domain\Projects\Services\ConstructionProgressCalculator;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Media\MediaUrlResolver;
use App\Support\Projects\ProjectAtAGlance;
use App\Support\Projects\ProjectFilterService;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Settings\SettingsService;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicProjectController extends Controller
{
    public function index(Request $request, ProjectFilterService $filters): View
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

        $settings = app(SettingsService::class);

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
            'seo' => [
                'title' => ($activeCategory?->name ?? 'Projects').' — '.$settings->companyName(),
                'description' => filled($activeCategory?->description)
                    ? (string) $activeCategory->description
                    : $settings->tagline(),
                'canonical' => $activeCategory instanceof ProjectCategory
                    ? route('projects.index', ['category' => $activeCategory->slug])
                    : route('projects.index'),
                'og_type' => 'website',
            ],
        ]);
    }

    public function show(string $slug): View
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

        $ogImage = $cover instanceof Media
            ? url(app(MediaUrlResolver::class)->url($cover, 'original'))
            : null;

        $siteName = app(SettingsService::class)->companyName();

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
            'seo' => [
                'title' => $project->seoTitle().' — '.$siteName,
                'description' => $project->seoDescription(),
                'canonical' => $project->canonicalUrl(),
                'og_type' => 'article',
                'og_image' => $ogImage,
                'og_image_alt' => $cover?->alt_text ?: $project->name,
                'structured_data' => [
                    $this->breadcrumbSchema($project),
                    $this->residenceSchema($project, $ogImage),
                ],
            ],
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
    public function constructionProgress(string $slug): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'coverReference.media'])
            ->firstOrFail();

        $report = app(ConstructionProgressCalculator::class)->resolve($project);

        abort_if($report === null, 404);

        $cover = $this->publicImages(collect([$project->coverReference]))->first();

        $ogImage = $cover instanceof Media
            ? url(app(MediaUrlResolver::class)->url($cover, 'original'))
            : null;

        $siteName = app(SettingsService::class)->companyName();

        return view('projects.construction-progress', [
            'project' => $project,
            'report' => $report,
            'seo' => [
                'title' => 'Construction progress — '.$project->name.' — '.$siteName,
                'description' => $project->seoDescription(),
                'canonical' => route('projects.construction-progress', ['slug' => $project->slug]),
                'og_type' => 'article',
                'og_image' => $ogImage,
                'og_image_alt' => $cover?->alt_text ?: $project->name,
            ],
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

    /**
     * @return array<string, mixed>
     */
    private function breadcrumbSchema(Project $project): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => url('/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Projects',
                'item' => route('projects.index'),
            ],
        ];

        if ($project->category instanceof ProjectCategory) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $project->category->name,
                'item' => route('projects.index', ['category' => $project->category->slug]),
            ];
        }

        $items[] = [
            '@type' => 'ListItem',
            'position' => count($items) + 1,
            'name' => $project->name,
            'item' => $project->publicUrl(),
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * Only properties backed by actual project data are emitted.
     *
     * @return array<string, mixed>
     */
    private function residenceSchema(Project $project, ?string $ogImage): array
    {
        $address = array_filter([
            'streetAddress' => $project->address,
            'addressLocality' => $project->city,
            'addressRegion' => $project->area,
            'postalCode' => $project->postal_code,
        ], static fn (?string $value): bool => filled($value));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Residence',
            'name' => $project->name,
            'url' => $project->publicUrl(),
            'description' => $project->seoDescription(),
            'image' => $ogImage,
            'address' => $address === [] ? null : ['@type' => 'PostalAddress'] + $address,
        ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }
}
