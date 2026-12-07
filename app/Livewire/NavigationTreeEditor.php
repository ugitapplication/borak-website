<?php

namespace App\Livewire;

use App\Filament\Resources\Navigation\Concerns\PreparesNavigationItemData;
use App\Filament\Resources\Navigation\Schemas\NavigationItemForm;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\Navigation\NavigationMenu;
use App\Support\Permissions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Visual tree editor for one menu (header or footer).
 *
 * Dragging reorders within a level and nests under another item. Every
 * drop rewrites parent_id + sort_order for the affected sibling sets
 * only, renumbering 10 / 20 / 30. The admin never sees a number.
 */
class NavigationTreeEditor extends Component implements HasForms
{
    use InteractsWithForms, PreparesNavigationItemData;

    public string $location;

    public string $search = '';

    /** @var array<int, int> */
    public array $expanded = [];

    public ?array $data = [];

    public ?int $editingId = null;

    public bool $slideOverOpen = false;

    public string $slideOverTitle = 'Add a menu item';

    public ?int $deletingId = null;

    public string $deleteMode = 'promote';

    public int $deletingChildrenCount = 0;

    public ?int $renamingId = null;

    public string $renamingLabel = '';

    /** Plain-language message shown when a move is rejected. */
    public ?string $notice = null;

    /** Ids ticked for a bulk action. */
    public array $selected = [];

    /** Which preview mini-tab is showing: header, overlay or footer. */
    public string $previewTab = 'header';

    public bool $bulkDeleting = false;

    public string $bulkDeleteMode = 'promote';

    public int $bulkDeletingChildrenCount = 0;

    public function mount(string $location): void
    {
        abort_unless(array_key_exists($location, NavigationItem::locations()), 404);
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_VIEW), 403);

        $this->location = $location;
        $this->previewTab = $location === NavigationItem::LOCATION_FOOTER ? 'footer' : 'header';
        $this->expanded = NavigationItem::query()
            ->forLocation($location)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function form(Schema $schema): Schema
    {
        return NavigationItemForm::configure($schema, withOrderField: false)
            ->statePath('data')
            ->model($this->editingRecord());
    }

    public function render(): mixed
    {
        $headerPreview = $this->previewMenu(NavigationItem::LOCATION_HEADER);
        $footerPreview = $this->previewMenu(NavigationItem::LOCATION_FOOTER);

        return view('livewire.navigation-tree-editor', [
            'tree' => $this->tree(),
            'canCreate' => auth()->user()?->can(Permissions::NAVIGATION_CREATE) ?? false,
            'canUpdate' => auth()->user()?->can(Permissions::NAVIGATION_UPDATE) ?? false,
            'canDelete' => auth()->user()?->can(Permissions::NAVIGATION_DELETE) ?? false,
            'headerPreview' => $headerPreview,
            'footerPreview' => $footerPreview,
            'headerPrimary' => $this->headerPrimaryLinks($headerPreview),
            'footerGroups' => $this->footerGroups($footerPreview),
        ]);
    }

    /**
     * The public menu for one location, built through the same
     * NavigationMenu the public site uses, so the preview can never
     * drift from what visitors see. Called fresh on every render, so
     * every tree edit shows up in the preview immediately.
     *
     * @return Collection<int, NavigationItem>
     */
    public function previewMenu(string $location): Collection
    {
        return app(NavigationMenu::class)->forLocation($location);
    }

    /**
     * The two inline links visitors see in the site header, resolved
     * exactly as the public header resolves them: by system key
     * first, falling back to the resolved URL path.
     *
     * @param  Collection<int, NavigationItem>  $header
     * @return array{projects: ?NavigationItem, about: ?NavigationItem}
     */
    public function headerPrimaryLinks(Collection $header): array
    {
        $find = static function (Collection $items, string $key, string $path): ?NavigationItem {
            return $items->first(
                static fn (NavigationItem $item): bool => $item->key === $key,
            ) ?? $items->first(
                static fn (NavigationItem $item): bool => trim(
                    (string) parse_url($item->resolvedUrl(), PHP_URL_PATH),
                    '/',
                ) === $path,
            );
        };

        return [
            'projects' => $find($header, 'projects', 'projects'),
            'about' => $find($header, 'about-us', 'about-us'),
        ];
    }

    /**
     * Footer link groups, grouped exactly as the public footer groups
     * them: root items carrying a matching system key provide a
     * group, and any root without a key lands in Legal. A group shows
     * the root children, or the root itself when it has none.
     *
     * @param  Collection<int, NavigationItem>  $footer
     * @return array<string, Collection<int, NavigationItem>>
     */
    public function footerGroups(Collection $footer): array
    {
        $keyToGroup = [
            'company' => 'Company',
            'footer-projects' => 'Projects',
            'footer-investors' => 'Investors',
            'footer-governance' => 'Governance',
            'legal' => 'Legal',
        ];

        $groups = [
            'Company' => collect(),
            'Projects' => collect(),
            'Investors' => collect(),
            'Governance' => collect(),
            'Legal' => collect(),
        ];

        $unmatched = collect();

        foreach ($footer as $item) {
            $group = $keyToGroup[$item->key ?? ''] ?? null;

            if ($group === null) {
                $unmatched->push($item);

                continue;
            }

            $groups[$group] = $item->children->isNotEmpty()
                ? collect($item->children)
                : collect([$item]);
        }

        if ($unmatched->isNotEmpty()) {
            $groups['Legal'] = $groups['Legal']->merge($unmatched)->unique('id')->values();
        }

        return array_filter(
            $groups,
            static fn (Collection $items): bool => $items->isNotEmpty(),
        );
    }

    /**
     * Nested tree for this menu: each node carries its label, its
     * destination (page title or URL), its active state, its children
     * and its depth. A search narrows the tree to matches plus their
     * ancestors, so the editor keeps the context of each hit.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tree(): array
    {
        $items = NavigationItem::query()
            ->forLocation($this->location)
            ->with('page')
            ->ordered()
            ->get();

        $visibleIds = null;

        if (trim($this->search) !== '') {
            $visibleIds = $this->visibleIdsForSearch($items, trim($this->search));
        }

        // An item whose parent lives in the other menu, or was removed,
        // never appears in the public tree, but the editor still needs
        // to see it, so it is shown at the top level here with a badge
        // explaining why visitors cannot see it.
        $ids = $items->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $idSet = array_flip($ids);

        $childrenByParent = $items->groupBy(
            static fn (NavigationItem $item): int => $item->parent_id !== null
                && isset($idSet[(int) $item->parent_id])
                ? (int) $item->parent_id
                : 0,
        );

        $hiddenReasons = [];
        $lookup = $this->ancestorLookup($items);

        foreach ($items as $item) {
            $hiddenReasons[(int) $item->getKey()] = $this->hiddenReasonFor($item, $lookup);
        }

        return $this->buildTree($childrenByParent, 0, 0, $visibleIds, $hiddenReasons);
    }

    /**
     * Why this item does not appear on the public site, in plain
     * language, or null when visitors can see it. The reasons come
     * from the same rules the public renderer uses: the item own
     * active state and isRenderable(), then the same checks walked up
     * the parent chain, because a hidden parent hides its children.
     *
     * @param  Collection<int, NavigationItem>  $lookup
     */
    public function hiddenReasonFor(NavigationItem $item, Collection $lookup): ?string
    {
        if (! $item->is_active) {
            return 'Inactive';
        }

        if ($item->page_id !== null) {
            if (! $item->page instanceof Page || ! $item->page->isPublished()) {
                return 'Page is a draft';
            }
        } elseif (blank($item->url)) {
            return 'This item has no link yet';
        } elseif (! NavigationItem::isAbsoluteUrl((string) $item->url)
            && ! NavigationItem::isRootRelativeUrl((string) $item->url)
        ) {
            return 'The link is not a valid address';
        }

        $seen = [];
        $node = $item;

        while ($node->parent_id !== null) {
            $parentId = (int) $node->parent_id;

            if (isset($seen[$parentId])) {
                return null;
            }

            $seen[$parentId] = true;

            $parent = $lookup->get($parentId);

            if ($parent === null) {
                return 'Parent was removed';
            }

            if ($parent->location !== $item->location) {
                return 'Parent is in another menu';
            }

            if (! $parent->is_active) {
                return 'Parent is inactive';
            }

            if ($parent->page_id !== null) {
                if (! $parent->page instanceof Page || ! $parent->page->isPublished()) {
                    return 'Parent page is a draft';
                }
            } elseif (blank($parent->url)) {
                return 'Parent has no link yet';
            }

            $node = $parent;
        }

        return null;
    }

    /**
     * Every item in this menu plus any parent living outside it (other
     * menu, or removed), so the reason for a hidden item can be walked
     * up the chain. Two queries at most: parents, then grandparents.
     *
     * @param  Collection<int, NavigationItem>  $items
     * @return Collection<int, NavigationItem>
     */
    private function ancestorLookup(Collection $items): Collection
    {
        $lookup = $items->keyBy(static fn (NavigationItem $item): int => (int) $item->getKey());

        $missing = $items->pluck('parent_id')
            ->filter(static fn (mixed $id): bool => $id !== null && ! $lookup->has((int) $id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        for ($round = 0; $round < 2 && $missing !== []; $round++) {
            $found = NavigationItem::query()
                ->withTrashed()
                ->with('page')
                ->whereKey($missing)
                ->get();

            foreach ($found as $parent) {
                $lookup->put((int) $parent->getKey(), $parent);
            }

            $missing = $found->pluck('parent_id')
                ->filter(static fn (mixed $id): bool => $id !== null && ! $lookup->has((int) $id))
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        return $lookup;
    }

    /**
     * @param  Collection<int, Collection<int, NavigationItem>>  $childrenByParent
     * @param  array<int, true>|null  $visibleIds
     * @param  array<int, string|null>  $hiddenReasons
     * @return array<int, array<string, mixed>>
     */
    private function buildTree(Collection $childrenByParent, int $parentId, int $depth, ?array $visibleIds, array $hiddenReasons = []): array
    {
        $nodes = [];

        foreach ($childrenByParent->get($parentId, collect()) as $item) {
            $id = (int) $item->getKey();

            if ($visibleIds !== null && ! isset($visibleIds[$id])) {
                continue;
            }

            $children = $this->buildTree($childrenByParent, $id, $depth + 1, $visibleIds, $hiddenReasons);

            $nodes[] = [
                'id' => $id,
                'label' => $item->label,
                'destination' => $this->destinationFor($item),
                'is_active' => (bool) $item->is_active,
                'depth' => $depth,
                'children_count' => $childrenByParent->get($id, collect())->count(),
                'subtree_height' => $children === [] ? 0 : 1 + max(array_column($children, 'subtree_height')),
                'expanded' => $visibleIds !== null || in_array($id, $this->expanded, true),
                'children' => $children,
                'hidden_reason' => $hiddenReasons[$id] ?? null,
            ];
        }

        return $nodes;
    }

    /**
     * @param  Collection<int, NavigationItem>  $items
     * @return array<int, true>
     */
    private function visibleIdsForSearch(Collection $items, string $search): array
    {
        $byId = $items->keyBy(static fn (NavigationItem $item): int => (int) $item->getKey());
        $visible = [];

        foreach ($items as $item) {
            if (! str_contains(mb_strtolower((string) $item->label), mb_strtolower($search))) {
                continue;
            }

            $node = $item;

            while ($node !== null) {
                $visible[(int) $node->getKey()] = true;
                $node = $node->parent_id !== null ? $byId->get((int) $node->parent_id) : null;
            }
        }

        return $visible;
    }

    private function destinationFor(NavigationItem $item): string
    {
        if ($item->page_id !== null) {
            return $item->page?->title ?? $item->resolvedUrl();
        }

        return (string) $item->url;
    }

    public function toggleExpanded(int $id): void
    {
        if (in_array($id, $this->expanded, true)) {
            $this->expanded = array_values(array_diff($this->expanded, [$id]));
        } else {
            $this->expanded[] = $id;
        }
    }

    public function expandAll(): void
    {
        $this->expanded = NavigationItem::query()
            ->forLocation($this->location)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function collapseAll(): void
    {
        $this->expanded = [];
    }

    /**
     * One click, no confirmation: flip the Active switch.
     */
    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $item = NavigationItem::query()->findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        Notification::make()
            ->success()
            ->title($item->is_active
                ? "\"{$item->label}\" is now shown in the menu"
                : "\"{$item->label}\" is now hidden from the menu")
            ->send();
    }

    /**
     * Tick every item currently shown in the tree (a search narrows
     * the selection to its matches).
     */
    public function selectAllVisible(): void
    {
        $ids = [];

        $collect = static function (array $nodes) use (&$collect, &$ids): void {
            foreach ($nodes as $node) {
                $ids[] = $node['id'];
                $collect($node['children']);
            }
        };

        $collect($this->tree());

        $this->selected = $ids;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /**
     * @return array<int, int>
     */
    private function selectedIds(): array
    {
        return collect($this->selected)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, NavigationItem>
     */
    private function selectedItems(): Collection
    {
        $ids = $this->selectedIds();

        if ($ids === []) {
            return collect();
        }

        return NavigationItem::query()
            ->forLocation($this->location)
            ->whereKey($ids)
            ->get();
    }

    public function bulkEnable(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $count = $this->selectedItems()->count();

        if ($count === 0) {
            return;
        }

        NavigationItem::query()
            ->forLocation($this->location)
            ->whereKey($this->selectedIds())
            ->update(['is_active' => true]);

        $this->clearSelection();

        Notification::make()
            ->success()
            ->title($count === 1 ? '1 item is now shown in the menu' : "{$count} items are now shown in the menu")
            ->send();
    }

    public function bulkDisable(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $count = $this->selectedItems()->count();

        if ($count === 0) {
            return;
        }

        NavigationItem::query()
            ->forLocation($this->location)
            ->whereKey($this->selectedIds())
            ->update(['is_active' => false]);

        $this->clearSelection();

        Notification::make()
            ->success()
            ->title($count === 1 ? '1 item is now hidden from the menu' : "{$count} items are now hidden from the menu")
            ->send();
    }

    public function requestBulkDelete(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_DELETE), 403);

        if ($this->selectedIds() === []) {
            return;
        }

        $this->bulkDeleting = true;
        $this->bulkDeleteMode = 'promote';
        $this->bulkDeletingChildrenCount = NavigationItem::query()
            ->whereIn('parent_id', $this->selectedIds())
            ->count();
    }

    public function cancelBulkDelete(): void
    {
        $this->bulkDeleting = false;
        $this->bulkDeleteMode = 'promote';
        $this->bulkDeletingChildrenCount = 0;
    }

    /**
     * Delete every ticked item. "Move sub-items up one level" keeps
     * the sub-items under the nearest surviving parent (or the top
     * level when the whole branch is ticked); "Delete with sub-items"
     * removes the whole branches. Sibling sets touched by a move are
     * renumbered so the order stays clean.
     */
    public function confirmBulkDelete(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_DELETE), 403);

        if (! $this->bulkDeleting) {
            return;
        }

        $items = $this->selectedItems();

        if ($items->isEmpty()) {
            $this->cancelBulkDelete();

            return;
        }

        $count = $items->count();
        $selectedIds = $items->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $deleteWithChildren = $this->bulkDeleteMode === 'delete';

        DB::transaction(function () use ($items, $selectedIds, $deleteWithChildren): void {
            if ($deleteWithChildren) {
                $ids = $selectedIds;

                foreach ($items as $item) {
                    $ids = [...$ids, ...$this->descendantIds($item)];
                }

                NavigationItem::query()->whereKey(array_values(array_unique($ids)))->delete();

                return;
            }

            $byId = NavigationItem::query()
                ->forLocation($this->location)
                ->get()
                ->keyBy(static fn (NavigationItem $row): int => (int) $row->getKey());

            $selectedSet = array_flip($selectedIds);
            $affectedParents = [];

            foreach ($items as $item) {
                $newParentId = $this->effectiveParentId($item, $byId, $selectedSet);
                $affectedParents[] = $newParentId;
                $affectedParents[] = $item->parent_id !== null ? (int) $item->parent_id : null;

                foreach ($item->children()->ordered()->get() as $child) {
                    $child->update(['parent_id' => $newParentId]);
                }

                $item->delete();
            }

            foreach (array_unique($affectedParents) as $parentId) {
                $this->renumberSiblingSet($parentId);
            }
        });

        $this->clearSelection();
        $this->cancelBulkDelete();

        Notification::make()
            ->success()
            ->title($deleteWithChildren
                ? ($count === 1 ? '1 item and its sub-items were deleted' : "{$count} items and their sub-items were deleted")
                : ($count === 1 ? '1 item was deleted and its sub-items moved up one level' : "{$count} items were deleted and their sub-items moved up one level"))
            ->send();
    }

    /**
     * The nearest ancestor of $item that is not itself being deleted,
     * or null for the top level. Children of a deleted item land here
     * instead of under a parent that no longer exists.
     *
     * @param  Collection<int, NavigationItem>  $byId
     * @param  array<int, int>  $selectedSet
     */
    private function effectiveParentId(NavigationItem $item, Collection $byId, array $selectedSet): ?int
    {
        $parentId = $item->parent_id !== null ? (int) $item->parent_id : null;
        $seen = [];

        while ($parentId !== null && isset($selectedSet[$parentId]) && ! isset($seen[$parentId])) {
            $seen[$parentId] = true;
            $parent = $byId->get($parentId);
            $parentId = $parent !== null && $parent->parent_id !== null ? (int) $parent->parent_id : null;
        }

        return $parentId;
    }

    private function renumberSiblingSet(?int $parentId): void
    {
        $ids = NavigationItem::query()
            ->forLocation($this->location)
            ->where('parent_id', $parentId)
            ->ordered()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $this->renumberSiblings($ids);
    }

    public function openRename(int $id): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $item = NavigationItem::query()->findOrFail($id);

        $this->renamingId = $id;
        $this->renamingLabel = $item->label;
    }

    public function saveRename(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        if ($this->renamingId === null) {
            return;
        }

        $label = trim($this->renamingLabel);

        Validator::make(
            ['label' => $label],
            ['label' => ['required', 'string', 'max:100']],
        )->validate();

        NavigationItem::query()->findOrFail($this->renamingId)->update(['label' => $label]);

        $this->renamingId = null;
        $this->renamingLabel = '';
    }

    public function cancelRename(): void
    {
        $this->renamingId = null;
        $this->renamingLabel = '';
    }

    /**
     * Apply a drag-and-drop move. The browser already rejects drops
     * that would go too deep; this is the server-side backstop, and a
     * rejected move leaves the menu exactly as it was.
     */
    public function moveItem(int $id, ?int $newParentId, int $newIndex): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $this->notice = null;

        $item = NavigationItem::query()->findOrFail($id);

        if ($item->location !== $this->location) {
            $this->rejectMove('That item belongs to the other menu, so it cannot be moved here.');

            return;
        }

        $items = NavigationItem::query()->forLocation($this->location)->ordered()->get();
        $byId = $items->keyBy(static fn (NavigationItem $row): int => (int) $row->getKey());
        $childrenByParent = $items->groupBy(static fn (NavigationItem $row): int => (int) ($row->parent_id ?? 0));

        if ($newParentId !== null) {
            $parent = $byId->get($newParentId);

            if ($parent === null || $parent->location !== $this->location) {
                $this->rejectMove('That item cannot be placed there.');

                return;
            }

            if ($newParentId === $id || $this->isDescendantOf($byId, $newParentId, $id)) {
                $this->rejectMove('An item cannot be moved under itself or under one of its own sub-items.');

                return;
            }

            $newDepth = $this->itemDepth($byId, $newParentId) + 1;

            if ($newDepth + $this->subtreeHeight($childrenByParent, $id) > NavigationItem::MAX_DEPTH) {
                $this->rejectMove('That spot is too deep. Menus only go two levels down, so the item stays where it was.');

                return;
            }
        }

        $oldParentId = $item->parent_id !== null ? (int) $item->parent_id : null;

        $newSiblings = $childrenByParent->get($newParentId ?? 0, collect())
            ->reject(static fn (NavigationItem $row): bool => (int) $row->getKey() === $id)
            ->values()
            ->map(static fn (NavigationItem $row): int => (int) $row->getKey())
            ->all();

        $newIndex = max(0, min($newIndex, count($newSiblings)));
        array_splice($newSiblings, $newIndex, 0, [$id]);

        DB::transaction(function () use ($item, $newParentId, $oldParentId, $newSiblings, $childrenByParent, $id): void {
            $item->update(['parent_id' => $newParentId]);

            if ($oldParentId !== $newParentId) {
                $oldSiblings = $childrenByParent->get($oldParentId ?? 0, collect())
                    ->reject(static fn (NavigationItem $row): bool => (int) $row->getKey() === $id)
                    ->values()
                    ->map(static fn (NavigationItem $row): int => (int) $row->getKey())
                    ->all();

                $this->renumberSiblings($oldSiblings);
            }

            $this->renumberSiblings($newSiblings);
        });

        if ($newParentId !== null && ! in_array($newParentId, $this->expanded, true)) {
            $this->expanded[] = $newParentId;
        }
    }

    private function rejectMove(string $message): void
    {
        $this->notice = $message;

        Notification::make()
            ->warning()
            ->title($message)
            ->send();
    }

    /**
     * @param  Collection<int, NavigationItem>  $byId
     */
    private function isDescendantOf(Collection $byId, int $candidateId, int $ancestorId): bool
    {
        $node = $byId->get($candidateId);

        while ($node !== null && $node->parent_id !== null) {
            if ((int) $node->parent_id === $ancestorId) {
                return true;
            }

            $node = $byId->get((int) $node->parent_id);
        }

        return false;
    }

    /**
     * @param  Collection<int, NavigationItem>  $byId
     */
    private function itemDepth(Collection $byId, int $id): int
    {
        $depth = 0;
        $node = $byId->get($id);

        while ($node !== null && $node->parent_id !== null) {
            $depth++;
            $node = $byId->get((int) $node->parent_id);
        }

        return $depth;
    }

    /**
     * Longest chain below this item: 0 for an item with no sub-items.
     *
     * @param  Collection<int, Collection<int, NavigationItem>>  $childrenByParent
     */
    private function subtreeHeight(Collection $childrenByParent, int $id): int
    {
        $height = 0;

        foreach ($childrenByParent->get($id, collect()) as $child) {
            $height = max($height, 1 + $this->subtreeHeight($childrenByParent, (int) $child->getKey()));
        }

        return $height;
    }

    /**
     * @param  array<int, int>  $orderedIds
     */
    private function renumberSiblings(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $siblingId) {
            NavigationItem::query()->whereKey($siblingId)->update([
                'sort_order' => ($index + 1) * 10,
            ]);
        }
    }

    /**
     * Open the slide-over to add an item under $parentId (or at the top
     * level when null). The menu and the parent are already filled in.
     */
    public function openAddSubmenu(?int $parentId = null): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_CREATE), 403);

        $this->editingId = null;
        $this->slideOverOpen = true;
        $this->slideOverTitle = $parentId !== null
            ? 'Add a submenu item under "'.(NavigationItem::query()->find($parentId)?->label ?? '').'"'
            : 'Add a menu item';

        $this->form->fill([
            'label' => null,
            'link_type' => 'page',
            'page_id' => null,
            'url' => null,
            'target' => NavigationItem::TARGET_SELF,
            'is_active' => true,
            'location' => $this->location,
            'parent_id' => $parentId,
        ]);

        if ($parentId !== null && ! in_array($parentId, $this->expanded, true)) {
            $this->expanded[] = $parentId;
        }
    }

    public function openEdit(int $id): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

        $item = NavigationItem::query()->with('page')->findOrFail($id);

        $this->editingId = $id;
        $this->slideOverOpen = true;
        $this->slideOverTitle = 'Edit "'.$item->label.'"';

        $this->form->fill([
            'label' => $item->label,
            'link_type' => $item->page_id !== null ? 'page' : 'url',
            'page_id' => $item->page_id,
            'url' => $item->url,
            'target' => $item->target,
            'is_active' => (bool) $item->is_active,
            'location' => $item->location,
            'parent_id' => $item->parent_id,
        ]);
    }

    public function closeSlideOver(): void
    {
        $this->slideOverOpen = false;
        $this->editingId = null;
        $this->data = [];
    }

    /**
     * Save the slide-over form. A new item always lands at the end of
     * its level; an edited item keeps its place unless its parent
     * changed, in which case it lands at the end of its new level.
     */
    public function saveItem(): void
    {
        $data = $this->form->getState();
        $data = $this->normalizeNavigationData($data);

        unset($data['sort_order']);

        if ($this->editingId === null) {
            abort_unless(auth()->user()?->can(Permissions::NAVIGATION_CREATE), 403);

            $data['sort_order'] = $this->sortOrderAtEnd($data['location'], $data['parent_id']);

            $item = NavigationItem::create($data);

            Notification::make()
                ->success()
                ->title("\"{$item->label}\" was added to the menu")
                ->send();
        } else {
            abort_unless(auth()->user()?->can(Permissions::NAVIGATION_UPDATE), 403);

            $item = NavigationItem::query()->findOrFail($this->editingId);

            if ((int) ($data['parent_id'] ?? 0) !== (int) ($item->parent_id ?? 0)
                || $data['location'] !== $item->location
            ) {
                $data['sort_order'] = $this->sortOrderAtEnd($data['location'], $data['parent_id']);
            } else {
                $data['sort_order'] = $item->sort_order;
            }

            $item->update($data);

            Notification::make()
                ->success()
                ->title("\"{$item->label}\" was saved")
                ->send();
        }

        if ($item->parent_id !== null && ! in_array((int) $item->parent_id, $this->expanded, true)) {
            $this->expanded[] = (int) $item->parent_id;
        }

        $this->closeSlideOver();
    }

    private function sortOrderAtEnd(string $location, ?int $parentId): int
    {
        $max = NavigationItem::query()
            ->forLocation($location)
            ->where('parent_id', $parentId)
            ->max('sort_order');

        return ($max === null ? 0 : (int) $max) + 10;
    }

    public function requestDelete(int $id): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_DELETE), 403);

        $item = NavigationItem::query()->findOrFail($id);

        $this->deletingId = $id;
        $this->deleteMode = 'promote';
        $this->deletingChildrenCount = $item->children()->count();
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->deleteMode = 'promote';
        $this->deletingChildrenCount = 0;
    }

    /**
     * Delete with a choice, never a dead end. "Move children up" keeps
     * the sub-items under this item's parent; "Delete with children"
     * removes the whole branch.
     */
    public function confirmDelete(): void
    {
        abort_unless(auth()->user()?->can(Permissions::NAVIGATION_DELETE), 403);

        if ($this->deletingId === null) {
            return;
        }

        $item = NavigationItem::query()->findOrFail($this->deletingId);
        $label = $item->label;
        $parentId = $item->parent_id !== null ? (int) $item->parent_id : null;

        DB::transaction(function () use ($item, $parentId): void {
            if ($this->deleteMode === 'delete') {
                $ids = $this->descendantIds($item);
                $ids[] = (int) $item->getKey();

                NavigationItem::query()->whereKey($ids)->delete();

                return;
            }

            $children = $item->children()->ordered()->get();

            $remainingSiblings = NavigationItem::query()
                ->forLocation($item->location)
                ->where('parent_id', $parentId)
                ->whereKeyNot((int) $item->getKey())
                ->ordered()
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $orderedIds = $remainingSiblings;

            foreach ($children as $child) {
                $child->update(['parent_id' => $parentId]);
                $orderedIds[] = (int) $child->getKey();
            }

            $item->delete();

            $this->renumberSiblings($orderedIds);
        });

        Notification::make()
            ->success()
            ->title($this->deleteMode === 'delete'
                ? "\"{$label}\" and its sub-items were deleted"
                : "\"{$label}\" was deleted and its sub-items moved up one level")
            ->send();

        $this->cancelDelete();

        $this->selected = NavigationItem::query()
            ->whereKey($this->selectedIds())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function descendantIds(NavigationItem $item): array
    {
        $ids = [];

        foreach ($item->children()->get() as $child) {
            $ids[] = (int) $child->getKey();
            $ids = [...$ids, ...$this->descendantIds($child)];
        }

        return $ids;
    }

    private function editingRecord(): NavigationItem
    {
        if ($this->editingId !== null) {
            return NavigationItem::query()->find($this->editingId) ?? new NavigationItem;
        }

        return new NavigationItem([
            'location' => $this->location,
        ]);
    }
}
