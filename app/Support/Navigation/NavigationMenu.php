<?php

namespace App\Support\Navigation;

use App\Models\NavigationItem;
use Illuminate\Support\Collection;

final class NavigationMenu
{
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

        return $this->build($childrenByParent, 0, 0);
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
}
