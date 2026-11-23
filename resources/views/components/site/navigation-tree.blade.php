@props([
    'items',
    'depth' => 0,
    'variant' => 'mega',
])

@php
    $items = collect($items);
    $isRoot = $depth === 0;
@endphp

@if ($items->isNotEmpty())
    @if ($variant === 'mega' && $isRoot)
        <ul class="mega-panel__list">
            @foreach ($items as $index => $item)
                @php
                    $hasChildren = $item->children->isNotEmpty();
                @endphp

                <li>
                    <a
                        href="{{ $item->resolvedUrl() }}"
                        @if ($item->isCurrent()) aria-current="page" @endif
                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                        class="mega-panel__link"
                    >
                        <span class="flex items-baseline gap-3">
                            <span class="mega-panel__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="mega-panel__title">{{ $item->label }}</span>
                        </span>

                        @if ($item->opensInNewTab())
                            <span class="sr-only"> (opens in a new tab)</span>
                        @endif
                    </a>

                    @if ($hasChildren)
                        <x-site.navigation-tree
                            :items="$item->children"
                            :depth="$depth + 1"
                            variant="mega"
                        />
                    @endif
                </li>
            @endforeach
        </ul>
    @elseif ($variant === 'mega')
        <ul class="mega-panel__sublist">
            @foreach ($items as $item)
                <li>
                    <a
                        href="{{ $item->resolvedUrl() }}"
                        @if ($item->isCurrent()) aria-current="page" @endif
                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                        class="mega-panel__sublink"
                    >
                        {{ $item->label }}

                        @if ($item->opensInNewTab())
                            <span class="sr-only"> (opens in a new tab)</span>
                        @endif
                    </a>

                    @if ($item->children->isNotEmpty())
                        <x-site.navigation-tree
                            :items="$item->children"
                            :depth="$depth + 1"
                            variant="mega"
                        />
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <ul class="menu-overlay__sublist {{ $depth > 0 ? 'menu-overlay__sublist--nested' : '' }}">
            @foreach ($items as $item)
                <li>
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

                    @if ($item->children->isNotEmpty())
                        <x-site.navigation-tree
                            :items="$item->children"
                            :depth="$depth + 1"
                            variant="overlay"
                        />
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endif
