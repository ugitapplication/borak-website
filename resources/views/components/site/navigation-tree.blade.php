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
        @php
            // A child with children of its own is a group column ("Who We
            // Are", "Leadership"); a child without children is a plain
            // link. Groups come from the menu data in admin, never from
            // hard-coded headings, so any menu can grow a group by
            // adding sub-items under one of its children.
            $grouped = $items->contains(fn ($item) => $item->children->isNotEmpty());
            $delay = 60;
        @endphp

        @if ($grouped)
            <div class="mega-panel__groups">
                @foreach ($items as $group)
                    @if ($group->children->isNotEmpty())
                        <section class="mega-panel__group" aria-label="{{ $group->label }}">
                            <a
                                href="{{ $group->resolvedUrl() }}"
                                @if ($group->isCurrent()) aria-current="page" @endif
                                @if ($group->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                class="mega-panel__group-title"
                                style="--d: {{ $delay }}ms"
                            >
                                <span>{{ $group->label }}</span>
                                <svg class="mega-panel__arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M7 17 17 7M8 7h9v9" />
                                </svg>
                            </a>

                            @php $delay += 45; @endphp

                            <ul class="mega-panel__links">
                                @foreach ($group->children as $index => $item)
                                    <li>
                                        <a
                                            href="{{ $item->resolvedUrl() }}"
                                            @if ($item->isCurrent()) aria-current="page" @endif
                                            @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                            class="mega-panel__link"
                                            style="--d: {{ $delay }}ms"
                                        >
                                            <span class="mega-panel__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                            <span class="mega-panel__title">{{ $item->label }}</span>
                                            <svg class="mega-panel__arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                <path d="M7 17 17 7M8 7h9v9" />
                                            </svg>

                                            @if ($item->opensInNewTab())
                                                <span class="sr-only"> (opens in a new tab)</span>
                                            @endif
                                        </a>
                                    </li>

                                    @php $delay += 45; @endphp
                                @endforeach
                            </ul>
                        </section>
                    @endif
                @endforeach

                @php
                    $flatItems = $items->filter(fn ($item) => $item->children->isEmpty());
                @endphp

                @if ($flatItems->isNotEmpty())
                    <section class="mega-panel__group" aria-label="More">
                        <ul class="mega-panel__links">
                            @foreach ($flatItems as $index => $item)
                                <li>
                                    <a
                                        href="{{ $item->resolvedUrl() }}"
                                        @if ($item->isCurrent()) aria-current="page" @endif
                                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                        class="mega-panel__link"
                                        style="--d: {{ $delay }}ms"
                                    >
                                        <span class="mega-panel__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="mega-panel__title">{{ $item->label }}</span>
                                        <svg class="mega-panel__arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                            <path d="M7 17 17 7M8 7h9v9" />
                                        </svg>

                                        @if ($item->opensInNewTab())
                                            <span class="sr-only"> (opens in a new tab)</span>
                                        @endif
                                    </a>
                                </li>

                                @php $delay += 45; @endphp
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @else
            <ul class="mega-panel__flat">
                @foreach ($items as $index => $item)
                    <li>
                        <a
                            href="{{ $item->resolvedUrl() }}"
                            @if ($item->isCurrent()) aria-current="page" @endif
                            @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                            class="mega-panel__link"
                            style="--d: {{ $delay }}ms"
                        >
                            <span class="mega-panel__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="mega-panel__title">{{ $item->label }}</span>
                            <svg class="mega-panel__arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M7 17 17 7M8 7h9v9" />
                            </svg>

                            @if ($item->opensInNewTab())
                                <span class="sr-only"> (opens in a new tab)</span>
                            @endif
                        </a>
                    </li>

                    @php $delay += 45; @endphp
                @endforeach
            </ul>
        @endif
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
