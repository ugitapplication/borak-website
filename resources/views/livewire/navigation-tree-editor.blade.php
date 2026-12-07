@once
    @push('styles')
        <style>
            .nav-tree { display: flex; flex-direction: column; gap: 1rem; }
            .nav-tree__toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
            .nav-tree__search { flex: 1 1 16rem; min-width: 12rem; border-radius: 0.5rem; border: 1px solid rgb(214 211 209); background: white; padding: 0.5rem 0.75rem; font-size: 0.875rem; }
            .nav-tree__button { border-radius: 0.5rem; border: 1px solid rgb(214 211 209); background: white; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-weight: 500; cursor: pointer; }
            .nav-tree__button--primary { border-color: #0F298F; background: #0F298F; color: white; }
            .nav-tree__button--danger { border-color: rgb(220 38 38); background: rgb(220 38 38); color: white; }
            .nav-tree__notice { border-radius: 0.5rem; border: 1px solid rgb(253 224 71); background: rgb(254 249 195); padding: 0.75rem 1rem; font-size: 0.875rem; }
            .nav-tree__list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.25rem; }
            .nav-tree__list--nested { margin-left: 1.75rem; padding-left: 0.75rem; border-left: 2px solid rgb(231 229 228); }
            .nav-tree__item { border-radius: 0.5rem; }
            .nav-tree__row { display: flex; align-items: center; gap: 0.5rem; border: 1px solid rgb(231 229 228); border-radius: 0.5rem; background: white; padding: 0.5rem 0.75rem; }
            .nav-tree__controls { display: contents; }
            @media (max-width: 640px) {
                .nav-tree__row { flex-wrap: wrap; }
                .nav-tree__controls { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-basis: 100%; }
            }
            .nav-tree__handle { cursor: grab; color: rgb(168 162 158); font-size: 1rem; line-height: 1; touch-action: none; }
            .nav-tree__handle:active { cursor: grabbing; }
            .nav-tree__expand { width: 1.5rem; height: 1.5rem; border: none; background: transparent; cursor: pointer; font-size: 0.75rem; color: rgb(87 83 78); }
            .nav-tree__expand--spacer { visibility: hidden; }
            .nav-tree__main { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
            .nav-tree__label { font-weight: 600; font-size: 0.875rem; text-align: left; background: none; border: none; padding: 0; cursor: pointer; color: rgb(28 25 23); }
            .nav-tree__destination { font-size: 0.75rem; color: rgb(120 113 108); background: none; border: none; padding: 0; cursor: pointer; text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .nav-tree__rename { display: flex; gap: 0.5rem; align-items: center; }
            .nav-tree__rename input { border-radius: 0.375rem; border: 1px solid #0F298F; padding: 0.25rem 0.5rem; font-size: 0.875rem; min-width: 0; }
            .nav-tree__count { font-size: 0.75rem; color: rgb(120 113 108); white-space: nowrap; }
            .nav-tree__switch { border-radius: 9999px; border: 1px solid rgb(214 211 209); background: rgb(231 229 228); color: rgb(87 83 78); font-size: 0.75rem; font-weight: 600; padding: 0.25rem 0.625rem; cursor: pointer; white-space: nowrap; }
            .nav-tree__switch[data-on="true"] { background: #0F298F; border-color: #0F298F; color: white; }
            .nav-tree__action { border: none; background: transparent; color: rgb(87 83 78); font-size: 0.8125rem; cursor: pointer; white-space: nowrap; padding: 0.25rem; }
            .nav-tree__action:hover { color: #0F298F; }
            .nav-tree__action--danger:hover { color: rgb(220 38 38); }
            .nav-tree__empty { border: 1px dashed rgb(214 211 209); border-radius: 0.5rem; padding: 1.5rem; text-align: center; color: rgb(120 113 108); font-size: 0.875rem; }
            .nav-tree__ghost { opacity: 0.4; }
            .nav-tree__drag { background: rgb(239 246 255); }
            .nav-tree__overlay { position: fixed; inset: 0; background: rgb(0 0 0 / 0.4); z-index: 40; }
            .nav-tree__panel { position: fixed; top: 0; right: 0; bottom: 0; width: min(32rem, 100%); background: white; z-index: 50; overflow-y: auto; padding: 1.5rem; box-shadow: -0.25rem 0 1rem rgb(0 0 0 / 0.15); }
            .nav-tree__panel h2 { font-size: 1.125rem; font-weight: 700; margin: 0 0 0.25rem; }
            .nav-tree__panel p { font-size: 0.875rem; color: rgb(120 113 108); margin: 0 0 1rem; }
            .nav-tree__panel-actions { display: flex; gap: 0.75rem; margin-top: 1.25rem; }
            .nav-tree__dialog { position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; padding: 1rem; }
            .nav-tree__dialog-card { background: white; border-radius: 0.75rem; padding: 1.5rem; max-width: 28rem; width: 100%; box-shadow: 0 0.5rem 2rem rgb(0 0 0 / 0.2); position: relative; z-index: 50; }
            .nav-tree__dialog-card h2 { font-size: 1.125rem; font-weight: 700; margin: 0 0 0.5rem; }
            .nav-tree__dialog-card p { font-size: 0.875rem; color: rgb(87 83 78); margin: 0 0 1rem; }
            .nav-tree__choice { display: flex; gap: 0.5rem; align-items: flex-start; border: 1px solid rgb(231 229 228); border-radius: 0.5rem; padding: 0.75rem; margin-bottom: 0.5rem; cursor: pointer; font-size: 0.875rem; }
            .nav-tree__choice strong { display: block; font-weight: 600; }
            .nav-tree__choice span { color: rgb(120 113 108); font-size: 0.8125rem; }
            .nav-tree__select { width: 1rem; height: 1rem; accent-color: #0F298F; flex-shrink: 0; cursor: pointer; }
            .nav-tree__hidden { flex-shrink: 0; border-radius: 9999px; background: rgb(254 243 199); color: rgb(146 64 14); border: 1px solid rgb(253 230 138); font-size: 0.75rem; font-weight: 600; padding: 0.25rem 0.625rem; white-space: nowrap; }
            .nav-tree__bulkbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; border-radius: 0.5rem; border: 1px solid #0F298F; background: rgb(239 246 255); padding: 0.5rem 0.75rem; font-size: 0.875rem; }
            .nav-tree__bulkbar strong { font-weight: 600; }
            .nav-preview { margin-top: 0.5rem; border: 1px solid rgb(231 229 228); border-radius: 0.75rem; background: white; padding: 1rem 1.25rem; }
            .nav-preview__head { margin-bottom: 0.75rem; }
            .nav-preview__title { font-size: 1rem; font-weight: 700; margin: 0 0 0.25rem; color: rgb(28 25 23); }
            .nav-preview__help { font-size: 0.8125rem; color: rgb(120 113 108); margin: 0; }
            .nav-preview__tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid rgb(231 229 228); margin-bottom: 1rem; }
            .nav-preview__tab { border: none; background: transparent; padding: 0.5rem 0.75rem; font-size: 0.875rem; font-weight: 500; color: rgb(120 113 108); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
            .nav-preview__tab[data-active="true"] { color: #0F298F; border-bottom-color: #0F298F; font-weight: 700; }
            .nav-preview__panel { font-size: 0.875rem; }
            .nav-preview__caption { font-size: 0.8125rem; color: rgb(120 113 108); margin: 0 0 0.5rem; }
            .nav-preview__empty { font-size: 0.875rem; color: rgb(120 113 108); margin: 0 0 0.5rem; }
            .nav-preview__links { list-style: none; margin: 0 0 0.75rem; padding: 0; display: flex; flex-wrap: wrap; gap: 0.5rem 1.25rem; }
            .nav-preview__links a { color: #0F298F; text-decoration: none; font-weight: 600; }
            .nav-preview__links a:hover { text-decoration: underline; }
            .nav-preview__group { margin-bottom: 1rem; }
            .nav-preview__group:last-child { margin-bottom: 0; }
            .nav-preview__group-title { font-size: 0.8125rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: rgb(87 83 78); margin: 0 0 0.5rem; }
            .nav-preview__overlay .menu-overlay__sublist { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.25rem; }
            .nav-preview__overlay .menu-overlay__sublist--nested { margin-left: 1.25rem; padding-left: 0.75rem; border-left: 2px solid rgb(231 229 228); }
            .nav-preview__overlay .menu-overlay__sublink, .nav-preview__overlay .menu-overlay__subgroup-label { color: rgb(28 25 23); text-decoration: none; font-size: 0.875rem; line-height: 1.7; }
            .nav-preview__overlay .menu-overlay__subgroup-label { font-weight: 700; }
            .nav-preview__overlay .menu-overlay__sublink:hover, .nav-preview__overlay .menu-overlay__subgroup-label:hover { color: #0F298F; text-decoration: underline; }
        </style>
    @endpush
    @push('scripts')
        @vite('resources/js/navigation-tree.js')
    @endpush
@endonce

<div class="nav-tree" data-navigation-tree data-location="{{ $location }}">
    <div class="nav-tree__toolbar">
        <input
            type="search"
            class="nav-tree__search"
            placeholder="Search menu items by name"
            aria-label="Search menu items by name"
            wire:model.live.debounce.300ms="search"
        />

        <button type="button" class="nav-tree__button" wire:click="expandAll">Expand all</button>
        <button type="button" class="nav-tree__button" wire:click="collapseAll">Collapse all</button>

        @if ($canCreate)
            <button type="button" class="nav-tree__button nav-tree__button--primary" wire:click="openAddSubmenu(null)">
                + Add menu item
            </button>
        @endif
    </div>

    <div class="nav-tree__bulkbar">
        <button type="button" class="nav-tree__button" wire:click="selectAllVisible">Select all</button>

        @if ($selected !== [])
            <strong>{{ count($selected) }} {{ count($selected) === 1 ? 'item' : 'items' }} selected</strong>

            @if ($canUpdate)
                <button type="button" class="nav-tree__button" wire:click="bulkEnable">Show</button>
                <button type="button" class="nav-tree__button" wire:click="bulkDisable">Hide</button>
            @endif

            @if ($canDelete)
                <button type="button" class="nav-tree__button nav-tree__button--danger" wire:click="requestBulkDelete">Delete</button>
            @endif

            <button type="button" class="nav-tree__action" wire:click="clearSelection">Clear selection</button>
        @else
            <span style="color: rgb(120 113 108);">Tick items to show, hide or delete several at once.</span>
        @endif
    </div>

    <p class="nav-tree__notice" data-navigation-tree-message @if ($notice === null) hidden @endif>
        {{ $notice }}
    </p>

    @if ($tree === [])
        <div class="nav-tree__empty">
            @if (trim($search) !== '')
                Nothing matches "{{ $search }}". Try a different name.
            @else
                This menu is empty. Add your first menu item above.
            @endif
        </div>
    @else
        <ul class="nav-tree__list" data-sortable-list data-parent-id="" data-depth="0">
            @foreach ($tree as $node)
                @include('livewire.partials.navigation-tree-node', [
                    'node' => $node,
                    'depth' => 0,
                    'canUpdate' => $canUpdate,
                    'canDelete' => $canDelete,
                    'canCreate' => $canCreate,
                ])
            @endforeach
        </ul>
    @endif

    <p style="font-size: 0.8125rem; color: rgb(120 113 108);">
        Drag items to reorder them or move them under another item. Menus only go two levels down.
        Switch an item off to hide it from the public site.
    </p>

    @include('livewire.partials.navigation-preview', [
        'previewTab' => $previewTab,
        'headerPreview' => $headerPreview,
        'footerPreview' => $footerPreview,
        'headerPrimary' => $headerPrimary,
        'footerGroups' => $footerGroups,
    ])

    @if ($slideOverOpen)
        <div class="nav-tree__overlay" wire:click="closeSlideOver"></div>
        <aside class="nav-tree__panel" role="dialog" aria-label="{{ $slideOverTitle }}">
            <h2>{{ $slideOverTitle }}</h2>
            <p>Choose a page or a custom link. The new item appears at the end of its level.</p>

            <form wire:submit="saveItem">
                {{ $this->form }}

                <div class="nav-tree__panel-actions">
                    <button type="submit" class="nav-tree__button nav-tree__button--primary">
                        {{ $editingId === null ? 'Add menu item' : 'Save changes' }}
                    </button>
                    <button type="button" class="nav-tree__button" wire:click="closeSlideOver">Cancel</button>
                </div>
            </form>
        </aside>
    @endif

    @if ($deletingId !== null)
        <div class="nav-tree__dialog" role="dialog" aria-label="Delete menu item">
            <div class="nav-tree__overlay" wire:click="cancelDelete"></div>
            <div class="nav-tree__dialog-card">
                <h2>Delete this menu item?</h2>

                @if ($deletingChildrenCount > 0)
                    <p>
                        This item has {{ $deletingChildrenCount }}
                        {{ $deletingChildrenCount === 1 ? 'sub-item' : 'sub-items' }}.
                        Choose what should happen to them.
                    </p>

                    <label class="nav-tree__choice">
                        <input type="radio" wire:model="deleteMode" value="promote" />
                        <span>
                            <strong>Move sub-items up one level (recommended)</strong>
                            <span>They stay in the menu, under this item's parent.</span>
                        </span>
                    </label>

                    <label class="nav-tree__choice">
                        <input type="radio" wire:model="deleteMode" value="delete" />
                        <span>
                            <strong>Delete this item and all its sub-items</strong>
                            <span>Everything under it is removed from the menu.</span>
                        </span>
                    </label>
                @else
                    <p>This item has no sub-items. It will be removed from the menu.</p>
                @endif

                <div class="nav-tree__panel-actions">
                    <button type="button" class="nav-tree__button nav-tree__button--danger" wire:click="confirmDelete">
                        Delete
                    </button>
                    <button type="button" class="nav-tree__button" wire:click="cancelDelete">Keep it</button>
                </div>
            </div>
        </div>
    @endif

    @if ($bulkDeleting)
        <div class="nav-tree__dialog" role="dialog" aria-label="Delete selected menu items">
            <div class="nav-tree__overlay" wire:click="cancelBulkDelete"></div>
            <div class="nav-tree__dialog-card">
                <h2>Delete {{ count($selected) }} {{ count($selected) === 1 ? 'menu item' : 'menu items' }}?</h2>

                @if ($bulkDeletingChildrenCount > 0)
                    <p>
                        Together they have {{ $bulkDeletingChildrenCount }}
                        {{ $bulkDeletingChildrenCount === 1 ? 'sub-item' : 'sub-items' }}.
                        Choose what should happen to them.
                    </p>

                    <label class="nav-tree__choice">
                        <input type="radio" wire:model="bulkDeleteMode" value="promote" />
                        <span>
                            <strong>Move sub-items up one level (recommended)</strong>
                            <span>They stay in the menu, under the nearest item that is not being deleted.</span>
                        </span>
                    </label>

                    <label class="nav-tree__choice">
                        <input type="radio" wire:model="bulkDeleteMode" value="delete" />
                        <span>
                            <strong>Delete these items and all their sub-items</strong>
                            <span>Everything under them is removed from the menu.</span>
                        </span>
                    </label>
                @else
                    <p>None of them have sub-items. They will be removed from the menu.</p>
                @endif

                <div class="nav-tree__panel-actions">
                    <button type="button" class="nav-tree__button nav-tree__button--danger" wire:click="confirmBulkDelete">
                        Delete
                    </button>
                    <button type="button" class="nav-tree__button" wire:click="cancelBulkDelete">Keep them</button>
                </div>
            </div>
        </div>
    @endif
</div>
