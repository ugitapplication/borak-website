@props([
    'items',
    'depth' => 0,
    'variant' => 'desktop',
])

@php
    $items = collect($items);
    $isRoot = $depth === 0;
    $isDesktop = $variant === 'desktop';

    if ($isDesktop) {
        $listClasses = $isRoot ? 'primary-nav__list' : 'primary-nav__submenu';
        $linkClasses = $isRoot ? 'primary-nav__link' : 'primary-nav__submenu-link';
    } else {
        $listClasses = $isRoot ? 'mobile-nav__list' : 'mobile-nav__sublist';
        $linkClasses = 'mobile-nav__link';
    }
@endphp

@if ($items->isNotEmpty())
    <ul
        @class([$listClasses])
        @if (! $isRoot && $isDesktop) data-nav-submenu @endif
    >
        @foreach ($items as $item)
            @php
                $hasChildren = $item->children->isNotEmpty();
                $isCurrent = $item->isCurrent();
                $opensInNewTab = $item->opensInNewTab();
            @endphp

            <li @class(['primary-nav__item' => $isDesktop]) @if ($isDesktop && $hasChildren) data-nav-item @endif>
                <a
                    href="{{ $item->resolvedUrl() }}"
                    @if ($isCurrent) aria-current="page" @endif
                    @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                    @class([$linkClasses])
                    @if ($isDesktop && $isRoot) data-nav-trigger @endif
                >
                    <span>{{ $item->label }}</span>

                    @if ($hasChildren)
                        <svg
                            class="{{ $isDesktop ? 'primary-nav__chevron' : 'mobile-nav__chevron' }}"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                            focusable="false"
                        >
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                        </svg>
                    @endif

                    @if ($opensInNewTab)
                        <span class="sr-only"> (opens in a new tab)</span>
                    @endif
                </a>

                @if ($hasChildren)
                    <x-site.navigation-tree
                        :items="$item->children"
                        :depth="$depth + 1"
                        :variant="$variant"
                    />
                @endif
            </li>
        @endforeach
    </ul>
@endif
