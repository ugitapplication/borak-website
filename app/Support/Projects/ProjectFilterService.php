<?php

namespace App\Support\Projects;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The single place that turns listing query parameters into a project
 * query (Phase 2, Navana pattern).
 *
 * The controller never builds filter logic itself. Every option offered
 * publicly is derived from published projects or CMS-managed categories —
 * no category name, location, or size band is hard-coded here.
 *
 * Size bands are land-area bands, converted to katha for comparison
 * (1 katha = 720 sq ft; 1 acre = 60.5 katha, approximate). They are a
 * filtering convenience only and are never displayed as a project fact.
 * No price filter exists: decision Q7 is unanswered, so prices are not
 * shown and cannot be filtered on.
 */
final class ProjectFilterService
{
    public const SIZE_SMALL = 'small';

    public const SIZE_MEDIUM = 'medium';

    public const SIZE_LARGE = 'large';

    public const SORT_NEWEST = 'newest';

    public const SORT_SIZE = 'size';

    public const SORT_STATUS = 'status';

    /**
     * @return array<string, string>
     */
    public static function sizeOptions(): array
    {
        return [
            self::SIZE_SMALL => 'Under 10 katha',
            self::SIZE_MEDIUM => '10 to 20 katha',
            self::SIZE_LARGE => 'Over 20 katha',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            ProjectStatus::Upcoming->value => ProjectStatus::Upcoming->label(),
            ProjectStatus::Ongoing->value => ProjectStatus::Ongoing->label(),
            ProjectStatus::Completed->value => ProjectStatus::Completed->label(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sortOptions(): array
    {
        return [
            self::SORT_NEWEST => 'Newest first',
            self::SORT_SIZE => 'Largest land area first',
            self::SORT_STATUS => 'By status',
        ];
    }

    /**
     * Locations offered as a filter, derived from published projects only.
     *
     * @return Collection<int, string>
     */
    public function locations(): Collection
    {
        return Project::query()
            ->published()
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->distinct()
            ->orderBy('area')
            ->pluck('area')
            ->values();
    }

    /**
     * Categories offered as a filter: CMS-managed categories that have
     * published projects.
     *
     * @return Collection<int, ProjectCategory>
     */
    public function categories(): Collection
    {
        return ProjectCategory::query()
            ->whereHas('projects', static fn (Builder $query): Builder => $query->published())
            ->ordered()
            ->get();
    }

    public function apply(Request $request, Builder $query): Builder
    {
        $query = $query->published()->with(['category', 'coverReference.media']);

        if ($request->filled('category')) {
            $query->whereHas(
                'category',
                static fn (Builder $categoryQuery): Builder => $categoryQuery
                    ->where('slug', (string) $request->query('category')),
            );
        }

        if ($request->filled('location')) {
            $query->where('area', (string) $request->query('location'));
        }

        if ($request->filled('status')) {
            $status = ProjectStatus::fromInput($request->query('status'));

            if ($status instanceof ProjectStatus && isset(self::statusOptions()[$status->value])) {
                $query->where('project_status', $status->value);
            }
        }

        if ($request->filled('size')) {
            $query = $this->applySizeFilter($query, (string) $request->query('size'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            if ($search !== '') {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

                $query->where(static function (Builder $searchQuery) use ($like): void {
                    $searchQuery
                        ->where('name', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhere('area', 'like', $like)
                        ->orWhere('city', 'like', $like);
                });
            }
        }

        return $this->applySort($query, (string) $request->query('sort', self::SORT_NEWEST));
    }

    private function applySizeFilter(Builder $query, string $size): Builder
    {
        // Land area is stored in sq ft, katha or acres. Convert every row to
        // katha inside the query so bands compare like with like.
        $katha = "(CASE land_area_unit WHEN 'sqft' THEN land_area_value / 720 WHEN 'acre' THEN land_area_value * 60.5 ELSE land_area_value END)";

        return match ($size) {
            self::SIZE_SMALL => $query->whereNotNull('land_area_value')->whereRaw($katha.' < 10'),
            self::SIZE_MEDIUM => $query->whereNotNull('land_area_value')->whereRaw($katha.' >= 10')->whereRaw($katha.' <= 20'),
            self::SIZE_LARGE => $query->whereNotNull('land_area_value')->whereRaw($katha.' > 20'),
            default => $query,
        };
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            self::SORT_SIZE => $query->orderByDesc('land_area_value')->orderBy('display_order')->orderBy('id'),
            self::SORT_STATUS => $query
                ->orderByRaw("CASE project_status WHEN 'upcoming' THEN 0 WHEN 'ongoing' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
                ->orderBy('display_order')
                ->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }
}
