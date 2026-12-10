{{--
    Template A document library. Documents arrive grouped by fiscal-year
    range (most-recent-first, with a count per year); inside a year they
    run in published order — no period bundles. The year sidebar is
    desktop-only; phones get a horizontal year selector that sticks under
    the header. A row names its file — the title links to the download
    and the actions carry Preview + Download — never a bare "Download PDF".
--}}
<div class="doc-library">
    <nav aria-label="Fiscal years" class="doc-library__mobile-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur lg:hidden">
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
        <p class="doc-library__sidebar-title">Fiscal year</p>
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
                                $document->published_at?->format('d M Y'),
                                $fileMeta,
                                $document->is_gated ? 'Sign-in required' : null,
                            ])->filter()->implode(' · ');
                        @endphp
                        <li class="document-row">
                            <p class="document-row__eyebrow">
                                <span class="document-row__type">{{ $document->type?->name ?? 'Uncategorised' }}</span>
                                @if (filled($document->periodLine()))
                                    <span class="document-row__period">{{ $document->periodLine() }}</span>
                                @endif
                            </p>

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

                            @if (filled($meta))
                                <span class="document-row__meta">{{ $meta }}</span>
                            @endif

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

                            @if (filled($document->summary))
                                <p class="document-row__summary">{{ $document->summary }}</p>
                            @endif

                            @if (! $file)
                                <p class="document-row__summary">File to be published.</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</div>
