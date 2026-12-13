{{--
    Template A document library. Documents arrive grouped by fiscal-year
    range (most-recent-first, with a count per year); inside a year they
    run in published order — no period bundles. Year-grouped hubs pass
    groupTitle "Year" and arrive grouped by calendar year instead. The
    year sidebar is
    desktop-only; phones get a horizontal year selector that sticks under
    the header. A row names its file — the title links to the download
    and the actions carry Preview + Download — never a bare "Download PDF".
    A search box and a type select filter the groups. The group heading
    already says the fiscal year, so the row meta shows just the period.
    One compact row per document inside a white list, so a library of
    fifty documents stays scannable instead of a long card scroll.
--}}
<div class="doc-library">
    <nav aria-label="{{ ($groupTitle ?? 'Fiscal year').'s' }}" class="doc-library__mobile-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur lg:hidden">
        <ul class="doc-library__mobile-years">
            @foreach ($yearGroups as $group)
                <li>
                    <a href="#{{ $group['anchor'] }}">
                        {{ $group['label'] }}
                        <span class="doc-library__count">{{ $group['count'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <aside class="doc-library__sidebar hidden lg:sticky lg:top-24 lg:block">
        <p class="doc-library__sidebar-title">{{ $groupTitle ?? 'Fiscal year' }}</p>
        <ul class="doc-library__years">
            @foreach ($yearGroups as $group)
                <li>
                    <a href="#{{ $group['anchor'] }}">
                        {{ $group['label'] }}
                        <span class="doc-library__count">{{ $group['count'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </aside>

    <div class="doc-library__content">
        <form class="doc-library__filters" method="get" action="{{ request()->url() }}" role="search" aria-label="Filter documents">
            <label class="sr-only" for="doc-filter-search">Search documents by title</label>
            <input type="search" id="doc-filter-search" name="q" value="{{ $search ?? '' }}" placeholder="Search by title…" autocomplete="off">
            @if (($filterTypes ?? collect())->count() > 1)
                <label class="sr-only" for="doc-filter-type">Filter by document type</label>
                <select id="doc-filter-type" name="type">
                    <option value="">All types</option>
                    @foreach ($filterTypes as $filterType)
                        <option value="{{ $filterType->slug }}" @selected(($activeType ?? null) === $filterType->slug)>{{ $filterType->name }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="inv-pill"><span class="inv-pill__fill" aria-hidden="true"></span><span class="inv-pill__label"><span>Filter</span><span aria-hidden="true">Filter</span></span></button>
            @if ($hasActiveFilters ?? false)
                <a class="doc-library__clear" href="{{ request()->url() }}">Clear</a>
            @endif
        </form>

        @foreach ($yearGroups as $group)
            <section class="doc-library__year" id="{{ $group['anchor'] }}" data-reveal>
                <h2 class="doc-library__year-title">{{ $group['label'] }}</h2>
                <p class="doc-library__year-count">{{ $group['count'] }} {{ $group['count'] === 1 ? 'document' : 'documents' }}</p>

                <ul class="document-list">
                    @foreach ($group['documents'] as $document)
                        @php
                            $file = $document->file;
                            $fileMeta = $file
                                ? collect([
                                    filled($file->extension) ? strtoupper($file->extension) : null,
                                    $file->formattedSize(),
                                ])->filter()->implode(' · ')
                                : null;
                            $meta = collect([
                                $document->displayDate()?->format('d M Y'),
                                $fileMeta,
                                $document->is_gated ? 'Sign-in required' : null,
                            ])->filter()->implode(' · ');
                        @endphp
                        <li class="document-row">
                            <div class="document-row__main">
                                <div class="document-row__heading">
                                    <span class="document-row__type">{{ $document->type?->name ?? 'Uncategorised' }}</span>

                                    @if ($file)
                                        <a
                                            class="document-row__link"
                                            href="{{ $document->downloadUrl() }}"
                                            download="{{ $file->original_name }}"
                                        >
                                            {{ $document->title }}
                                        </a>
                                    @else
                                        <span class="document-row__link">{{ $document->title }}</span>
                                    @endif
                                </div>

                                @if (filled($document->periodLine()) || filled($meta))
                                    <span class="document-row__meta">@if (filled($document->periodLine()))<span class="document-row__period">{{ $document->periodLine() }}</span>@if (filled($meta)) · @endif@endif{{ $meta }}</span>
                                @endif
                            </div>

                            @if ($file)
                                <div class="document-row__actions">
                                    <a
                                        class="document-row__preview"
                                        href="{{ $document->previewUrl() }}"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Preview {{ $file->original_name }}"
                                    >
                                        <svg class="document-row__action-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <span>Preview</span>
                                    </a>
                                    <a
                                        class="document-row__download"
                                        href="{{ $document->downloadUrl() }}"
                                        download="{{ $file->original_name }}"
                                        aria-label="Download {{ $file->original_name }}"
                                    >
                                        <svg class="document-row__action-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 21h16"/></svg>
                                        <span>Download</span>
                                    </a>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</div>
