<?php

namespace App\Support\Navigation;

use App\Models\NavigationItem;
use Illuminate\Support\Collection;

final class NavigationParentOptions
{
    /**
     * Parent choices for a menu item: same location, same tree, and only
     * items shallow enough that the child still fits within three levels.
     *
     * @return array<int, string>
     */
    public static function for(?string $location, ?NavigationItem $record = null): array
    {
        if (blank($location)) {
            return [];
        }

        $items = NavigationItem::query()
            ->forLocation($location)
            ->ordered()
            ->get(['id', 'label', 'parent_id']);

        $childrenByParent = $items->groupBy(
            static fn (NavigationItem $item): int => (int) ($item->parent_id ?? 0),
        );

        $excluded = self::excludedIds($items, $record);
        $options = [];
        $visited = [];

        $walk = static function (int $parentId, int $level) use (&$walk, $childrenByParent, &$options, &$visited, $excluded): void {
            foreach ($childrenByParent->get($parentId, collect()) as $item) {
                $id = (int) $item->getKey();

                if (isset($visited[$id])) {
                    continue;
                }

                $visited[$id] = true;

                if (isset($excluded[$id])) {
                    continue;
                }

                // Only levels 0 and 1 can be parents in a three-level menu.
                if ($level > NavigationItem::MAX_DEPTH - 1) {
                    continue;
                }

                $options[$id] = str_repeat('— ', $level).$item->label;

                if ($level < NavigationItem::MAX_DEPTH - 1) {
                    $walk($id, $level + 1);
                }
            }
        };

        $walk(0, 0);

        return $options;
    }

    /**
     * The record itself and all of its descendants cannot become its parent.
     *
     * @param  Collection<int, NavigationItem>  $items
     * @return array<int, true>
     */
    private static function excludedIds($items, ?NavigationItem $record): array
    {
        if (! $record?->exists) {
            return [];
        }

        $excluded = [(int) $record->getKey() => true];
        $queue = [(int) $record->getKey()];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            foreach ($items as $item) {
                if ((int) $item->parent_id !== $parentId) {
                    continue;
                }

                $id = (int) $item->getKey();

                if (isset($excluded[$id])) {
                    continue;
                }

                $excluded[$id] = true;
                $queue[] = $id;
            }
        }

        return $excluded;
    }
}
