<li
    wire:key="nav-item-{{ $node['id'] }}"
    data-item-id="{{ $node['id'] }}"
    data-subtree-height="{{ $node['subtree_height'] }}"
    class="nav-tree__item"
>
    <div class="nav-tree__row">
        @if ($canUpdate || $canDelete)
            <input
                type="checkbox"
                class="nav-tree__select"
                value="{{ $node['id'] }}"
                wire:model.live="selected"
                aria-label="Select {{ $node['label'] }}"
            />
        @endif

        @if ($canUpdate)
            <span class="nav-tree__handle" title="Drag to move this item" aria-hidden="true">&#8942;&#8942;</span>
        @endif

        @if ($node['children_count'] > 0)
            <button
                type="button"
                class="nav-tree__expand"
                wire:click="toggleExpanded({{ $node['id'] }})"
                aria-label="{{ $node['expanded'] ? 'Collapse' : 'Expand' }} {{ $node['label'] }}"
            >{{ $node['expanded'] ? '▾' : '▸' }}</button>
        @else
            <span class="nav-tree__expand nav-tree__expand--spacer" aria-hidden="true">▸</span>
        @endif

        <div class="nav-tree__main">
            @if ($renamingId === $node['id'])
                <span class="nav-tree__rename">
                    <input
                        type="text"
                        wire:model="renamingLabel"
                        wire:keydown.enter="saveRename"
                        aria-label="Menu item name"
                    />
                    <button type="button" class="nav-tree__action" wire:click="saveRename">Save</button>
                    <button type="button" class="nav-tree__action" wire:click="cancelRename">Cancel</button>
                </span>
            @else
                @if ($canUpdate)
                    <button type="button" class="nav-tree__label" wire:click="openRename({{ $node['id'] }})" title="Click to rename">
                        {{ $node['label'] }}
                    </button>
                    <button type="button" class="nav-tree__destination" wire:click="openEdit({{ $node['id'] }})" title="Click to edit where this links to">
                        {{ $node['destination'] }}
                    </button>
                @else
                    <span class="nav-tree__label">{{ $node['label'] }}</span>
                    <span class="nav-tree__destination">{{ $node['destination'] }}</span>
                @endif
            @endif
        </div>

        <div class="nav-tree__controls">
        @if (! empty($node['hidden_reason']))
            <span
                class="nav-tree__hidden"
                title="This item does not appear on the public site. Fix the cause and the badge goes away."
            >Hidden — {{ $node['hidden_reason'] }}</span>
        @endif

        @if ($node['children_count'] > 0)
            <span class="nav-tree__count">
                {{ $node['children_count'] }} {{ $node['children_count'] === 1 ? 'sub-item' : 'sub-items' }}
            </span>
        @endif

        @if ($canUpdate)
            <button
                type="button"
                class="nav-tree__switch"
                data-on="{{ $node['is_active'] ? 'true' : 'false' }}"
                wire:click="toggleActive({{ $node['id'] }})"
                role="switch"
                aria-checked="{{ $node['is_active'] ? 'true' : 'false' }}"
                aria-label="{{ $node['is_active'] ? 'Hide' : 'Show' }} {{ $node['label'] }} in the menu"
            >{{ $node['is_active'] ? 'Active' : 'Hidden' }}</button>
        @else
            <span class="nav-tree__count">{{ $node['is_active'] ? 'Active' : 'Hidden' }}</span>
        @endif

        @if ($canCreate && $node['depth'] < 2)
            <button type="button" class="nav-tree__action" wire:click="openAddSubmenu({{ $node['id'] }})">
                + Add submenu
            </button>
        @endif

        @if ($canUpdate)
            <button type="button" class="nav-tree__action" wire:click="openEdit({{ $node['id'] }})">Edit</button>
        @endif

        @if ($canDelete)
            <button type="button" class="nav-tree__action nav-tree__action--danger" wire:click="requestDelete({{ $node['id'] }})">Delete</button>
        @endif
        </div>
    </div>

    @if ($node['children'] !== [] && $node['expanded'])
        <ul
            class="nav-tree__list nav-tree__list--nested"
            data-sortable-list
            data-parent-id="{{ $node['id'] }}"
            data-depth="{{ $depth + 1 }}"
        >
            @foreach ($node['children'] as $child)
                @include('livewire.partials.navigation-tree-node', [
                    'node' => $child,
                    'depth' => $depth + 1,
                    'canUpdate' => $canUpdate,
                    'canDelete' => $canDelete,
                    'canCreate' => $canCreate,
                ])
            @endforeach
        </ul>
    @endif
</li>
