{{--
    Site navigation tree — renders a navigation item list recursively.

    Used by the full-screen menu overlay. The old desktop mega-panel
    variant was removed with the ERA header (Phase 1): the header no
    longer renders inline dropdowns, so there is exactly one rendering
    — the nested sublist. A child with children renders as a link to
    its own page styled as a group label, so every hub page stays
    reachable from inside the submenu.
--}}
@props([
    'items',
    'depth' => 0,
])

@php
    $items = collect($items);
@endphp

@if ($items->isNotEmpty())
    <ul class="menu-overlay__sublist {{ $depth > 0 ? 'menu-overlay__sublist--nested' : '' }}">
        @foreach ($items as $item)
            @php
                $hasChildren = $item->children->isNotEmpty();
            @endphp

            <li>
                @if ($hasChildren)
                    <a
                        href="{{ $item->resolvedUrl() }}"
                        @if ($item->isCurrent()) aria-current="page" @endif
                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                        class="menu-overlay__subgroup-label no-underline"
                    >
                        {{ $item->label }}

                        @if ($item->opensInNewTab())
                            <span class="sr-only"> (opens in a new tab)</span>
                        @endif
                    </a>

                    <x-site.navigation-tree
                        :items="$item->children"
                        :depth="$depth + 1"
                    />
                @else
                    <a
                        href="{{ $item->resolvedUrl() }}"
                        @if ($item->isCurrent()) aria-current="page" @endif
                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                        class="menu-overlay__sublink"
                    >
                        {{ $item->label }}

                        @if ($item->opensInNewTab())
                            <span class="sr-only"> (opens in a new tab)</span>
                        @endif
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
