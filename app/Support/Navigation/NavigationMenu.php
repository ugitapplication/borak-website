<?php

namespace App\Support\Navigation;

use App\Models\NavigationItem;
use App\Models\ProjectCategory;
use App\Support\Projects\ProjectFilterService;
use Illuminate\Support\Collection;

final class NavigationMenu
{
    public function __construct(private readonly ProjectFilterService $projectFilters) {}

    /**
     * Build the public tree for one location with a single eager-loaded
     * query. Filtering happens in memory because availability depends on
     * each linked Page's publication state.
     *
     * @return Collection<int, NavigationItem>
     */
    public function forLocation(string $location): Collection
    {
        $items = NavigationItem::query()
            ->forLocation($location)
            ->active()
            ->with('page')
            ->ordered()
            ->get();

        $childrenByParent = $items->groupBy(
            static fn (NavigationItem $item): int => (int) ($item->parent_id ?? 0),
        );

        $tree = $this->build($childrenByParent, 0, 0);

        if ($location === NavigationItem::LOCATION_HEADER) {
            $this->attachProjectCategories($tree);
        }

        return $tree;
    }

    /**
     * @param  Collection<int, Collection<int, NavigationItem>>  $childrenByParent
     * @return Collection<int, NavigationItem>
     */
    private function build(Collection $childrenByParent, int $parentId, int $depth): Collection
    {
        if ($depth > NavigationItem::MAX_DEPTH) {
            return collect();
        }

        return $childrenByParent
            ->get($parentId, collect())
            ->filter(static fn (NavigationItem $item): bool => $item->isRenderable())
            ->map(function (NavigationItem $item) use ($childrenByParent, $depth): NavigationItem {
                $item->setRelation(
                    'children',
                    $this->build($childrenByParent, (int) $item->getKey(), $depth + 1),
                );

                return $item;
            })
            ->values();
    }

    /**
     * Project types under the Projects root in the header menu (which is
     * what the full-screen menu overlay renders). The children are
     * in-memory items built from the same category list the Projects page
     * "Type" filter shows, so the menu and the filter always agree — no
     * category name or slug is hard-coded anywhere, and an admin rename
     * of the Projects item cannot break the match because it is made on
     * the item system key first, never the label. A root without a key
     * falls back to its resolved URL path, so an admin-added link to
     * /projects keeps working exactly as it did before keys existed.
     *
     * When no category has a published project the Projects item keeps
     * exactly the children it already had (usually none), so it renders
     * as a plain link with no expand button.
     */
    private function attachProjectCategories(Collection $roots): void
    {
        $projects = $roots->first(
            static fn (NavigationItem $item): bool => $item->key === 'projects',
        ) ?? $roots->first(
            static fn (NavigationItem $item): bool => trim(
                (string) parse_url($item->resolvedUrl(), PHP_URL_PATH),
                '/',
            ) === 'projects',
        );

        if (! $projects instanceof NavigationItem) {
            return;
        }

        $categories = $this->projectFilters->categories();

        if ($categories->isEmpty()) {
            return;
        }

        $children = $categories->map(
            static fn (ProjectCategory $category): NavigationItem => new NavigationItem([
                'label' => $category->name,
                'location' => NavigationItem::LOCATION_HEADER,
                'page_id' => null,
                'url' => '/projects?category='.$category->slug,
                'sort_order' => 0,
                'is_active' => true,
                'target' => NavigationItem::TARGET_SELF,
            ]),
        );

        $projects->setRelation(
            'children',
            $projects->children->merge($children)->values(),
        );
    }
}
