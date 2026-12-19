@extends('layouts.site')

@section('content')
    @php
        $resolver = app(\App\Support\Media\MediaUrlResolver::class);
        $settings = app(\App\Support\Settings\SettingsService::class);
        $contact = $settings->contact();
        $phoneHref = filled($contact['phone']) ? preg_replace('/[^0-9+]/', '', (string) $contact['phone']) : null;

        $facts = array_filter([
            'Project code' => $project->code,
            'Category' => $project->category?->name,
            'Status' => $project->project_status->label(),
            'Land area' => $project->landSizeLabel(),
            // Land-only facts, shown in Specifications ("Project facts")
            // on land projects only. A stored value on a non-Land
            // project never leaks here: the text rows are land-gated
            // and the price is gated inside pricePerKathaLabel().
            'Plot no.' => $project->isLand() ? $project->plot_no : null,
            'Land type' => $project->isLand() ? $project->land_type : null,
            'Facing' => $project->isLand() ? $project->facing : null,
            'Price per katha' => $project->pricePerKathaLabel(),
            'Deed / mutation status' => $project->isLand() ? $project->deed_mutation_status : null,
            'Buildings' => $project->building_count !== null ? (string) $project->building_count : null,
            'Floors' => $project->floor_count !== null ? (string) $project->floor_count : null,
            'Floor label' => $project->floor_label,
            'Basement floors' => $project->basement_count !== null ? (string) $project->basement_count : null,
            'Total units' => $project->total_units !== null ? (string) $project->total_units : null,
            'Parking spaces' => $project->parking_spaces !== null ? (string) $project->parking_spaces : null,
            'Parking' => $project->parking_info,
            'Construction started' => $project->construction_started_at?->format('M Y'),
            'Expected completion' => $project->expected_completion_at?->format('M Y'),
            'Actual completion' => $project->actual_completion_at?->format('M Y'),
            'Architect' => $project->architect,
            'RAJUK approval' => $project->rajuk_approval_ref,
        ], fn ($value) => filled($value));

        $areaLine = collect([$project->area, $project->city, $project->postal_code])
            ->filter(fn ($value) => filled($value))
            ->reject(fn ($value) => filled($project->address) && str_contains(mb_strtolower((string) $project->address), mb_strtolower((string) $value)))
            ->implode(', ');

        $locationLines = array_values(array_filter([
            $project->address,
            $areaLine,
        ], fn ($value) => filled($value)));

        // The expanded caption's location kicker is the area + city only
        // ("Gulshan, Dhaka"), never the street address; empty when the
        // project has no location data.
        $captionLocation = collect([$project->area, $project->city])
            ->filter(fn ($value) => filled($value))
            ->implode(', ');

        $statusDot = match ($project->project_status) {
            \App\Enums\ProjectStatus::Ongoing => 'bg-brand-500',
            \App\Enums\ProjectStatus::Upcoming => 'bg-amber-500',
            \App\Enums\ProjectStatus::Completed => 'bg-emerald-600',
            default => 'bg-muted',
        };

        $heroFacts = array_filter([
            ['label' => 'Status', 'value' => $project->project_status->label()],
            $project->actual_completion_at
                ? ['label' => 'Completed', 'value' => $project->actual_completion_at->format('M Y')]
                : ($project->expected_completion_at ? ['label' => 'Handover', 'value' => $project->expected_completion_at->format('M Y')] : null),
            $project->landSizeLabel() !== null
                ? ['label' => 'Land area', 'value' => $project->landSizeLabel()]
                : null,
            $project->total_units !== null ? ['label' => 'Units', 'value' => (string) $project->total_units] : null,
            $report !== null ? ['label' => 'Construction', 'value' => $report->overallPercentage.'% complete'] : null,
        ]);

        $crumbs = array_filter([
            ['label' => 'Home', 'url' => url('/')],
            ['label' => 'Projects', 'url' => route('projects.index')],
            $project->category ? ['label' => $project->category->name, 'url' => route('projects.index', ['category' => $project->category->slug])] : null,
            ['label' => $project->name],
        ]);

        $planMediaIds = collect($unitTypes)->pluck('plan_media_id')->filter()->all();
        $standalonePlans = $floorPlans->reject(fn ($media) => in_array($media->getKey(), $planMediaIds, true))->values();
        $firstBrochure = $brochures->first();
        $firstPlan = $standalonePlans->first() ?? collect($unitTypes)->pluck('planMedia')->filter()->first();
        $firstPlanDocument = $floorPlanDocuments->first();

        // Availability rows, read defensively: the column is a JSON
        // array of rows, but a row with no usable field is dropped
        // instead of rendering an empty line. Blank price means
        // "Price on request" at render time, never an invented price.
        $availabilityRows = collect(is_array($project->availability) ? $project->availability : [])
            ->filter(fn ($row) => is_array($row))
            ->map(fn (array $row) => [
                'floor' => trim((string) ($row['floor'] ?? '')),
                'unit' => trim((string) ($row['unit'] ?? '')),
                'type' => trim((string) ($row['type'] ?? '')),
                'area' => trim((string) ($row['area'] ?? '')),
                'status' => trim((string) ($row['status'] ?? '')),
                'price' => trim((string) ($row['price'] ?? '')),
            ])
            ->filter(fn (array $row) => $row['floor'] !== '' || $row['unit'] !== '' || $row['type'] !== '' || $row['area'] !== '' || $row['status'] !== '' || $row['price'] !== '')
            ->values()
            ->all();
        $hasAvailability = $availabilityRows !== [];

        $hasVideo = filled($project->video_url);

        // The feature photo never falls back to a gallery image.

        $moreFacts = collect($facts)->except([
            'Category', 'Status', 'Land area', 'Floors', 'Floor label',
            'Basement floors', 'Total units', 'RAJUK approval',
        ])->all();

        // Each label rendered once.
        $mergedFacts = collect($atAGlance)
            ->merge(collect($moreFacts)->map(fn ($value, $label) => ['label' => $label, 'value' => (string) $value])->values())
            ->unique(fn (array $row) => mb_strtolower($row['label']))
            ->values()
            ->all();

        // At A Glance shows seven key facts only, in this order: the
        // six curated facts plus Space Size, which sits next to Land
        // Size (the two size facts together). Land projects keep six:
        // Space Size is non-Land only, so a land page never shows the
        // row. The rest stays on the page in the Specifications
        // section, except the two deduped rows: Basement is covered by
        // Floors (e.g. "B2+G+20") and the Parking free text is covered
        // by Parking spaces. "Land Area in Katha" is a conversion of
        // Land Size, so it never appears twice either. Rows already
        // present in the admin-entered specifications are never
        // repeated there. Space Size is the one exception: it stays in
        // Specifications ("Project facts") as well as the band, because
        // it is a decision fact a buyer compares.
        $keyFactLabels = ['type', 'present status', 'total units', 'floors', 'land size', 'space size', 'parking spaces'];
        $droppedFactLabels = ['basement', 'parking'];

        $keyFacts = collect($mergedFacts)
            ->filter(function (array $row) use ($keyFactLabels, $project) {
                $label = mb_strtolower($row['label']);

                if (! in_array($label, $keyFactLabels, true)) {
                    return false;
                }

                // Space Size enters the band only from its dedicated
                // range: a legacy "Space size" specification item, or
                // a range stored before a switch to Land, stays in
                // Specifications and must not leak into the band.
                if ($label === 'space size') {
                    return $project->spaceSizeLabel() !== null;
                }

                return true;
            })
            ->sortBy(fn (array $row) => array_search(mb_strtolower($row['label']), $keyFactLabels, true))
            ->values()
            ->all();

        $specificationLabels = collect($specifications)
            ->flatMap(fn (array $group) => $group['items'] ?? [])
            ->map(fn (array $item) => mb_strtolower($item['label']))
            ->all();

        $specExtraFacts = collect($mergedFacts)
            ->reject(function (array $row) use ($keyFactLabels, $droppedFactLabels) {
                $label = mb_strtolower($row['label']);

                // Space Size stays in Project facts as well as the
                // band (see the key-facts comment above); every other
                // key fact leaves the full list once it is in the band.
                return $label !== 'space size' && in_array($label, [...$keyFactLabels, ...$droppedFactLabels, 'land area in katha'], true);
            })
            ->reject(fn (array $row) => in_array(mb_strtolower($row['label']), $specificationLabels, true))
            ->values()
            ->all();

        // Highlights are admin-entered short lines (ProjectForm repeater,
        // max 5).
        $highlights = collect($project->highlights ?? [])
            ->map(fn ($value) => is_array($value) ? ($value['text'] ?? null) : $value)
            ->map(fn ($value) => is_string($value) ? trim($value) : null)
            ->filter(fn ($value) => filled($value))
            ->values()
            ->all();

        $hasHighlights = $highlights !== [];

        $hasOverview = filled($project->tagline) || filled($project->short_description) || filled($project->detailed_description) || $hasHighlights;
        $hasFacts = $keyFacts !== [];

        // The enquiry band lists exactly two documents, by role rather
        // than by stored title: the brochure and the floor plans.
        $enquiryDocuments = array_filter([
            $firstBrochure ? ['label' => 'Brochure', 'url' => $resolver->url($firstBrochure), 'meta' => 'PDF · '.$firstBrochure->formattedSize()] : null,
            $firstPlanDocument
                ? ['label' => 'Floor plans', 'url' => $resolver->url($firstPlanDocument), 'meta' => 'PDF · '.$firstPlanDocument->formattedSize()]
                : ($firstPlan ? ['label' => 'Floor plans', 'url' => $resolver->url($firstPlan), 'meta' => 'Image'] : null),
        ]);

        $navItems = array_filter([
            ['id' => 'overview', 'label' => 'Overview'],
            $gallery->isNotEmpty() || $standalonePlans->isNotEmpty() || $hasVideo ? ['id' => 'gallery', 'label' => 'Gallery'] : null,
            $unitTypes !== [] ? ['id' => 'unit-types', 'label' => 'Unit types'] : null,
            $hasAvailability ? ['id' => 'available', 'label' => 'Available'] : null,
            $paymentPlan !== [] ? ['id' => 'payment-plan', 'label' => 'Payment plan'] : null,
            ($specifications !== [] || $specExtraFacts !== []) ? ['id' => 'specifications', 'label' => 'Specifications'] : null,
            $amenities->isNotEmpty() ? ['id' => 'amenities', 'label' => 'Amenities'] : null,
            $report !== null ? ['id' => 'progress', 'label' => 'Progress'] : null,
            $locationLines !== [] ? ['id' => 'location', 'label' => 'Location'] : null,
            ['id' => 'enquire', 'label' => 'Enquire'],
        ]);

        $mapQuery = $project->hasCoordinates()
            ? rtrim(rtrim((string) $project->latitude, '0'), '.').','.rtrim(rtrim((string) $project->longitude, '0'), '.')
            : null;
        $mapFallbackQuery = $locationLines !== [] ? urlencode(implode(', ', $locationLines)) : null;
    @endphp

    {{-- Without a cover the hero is shorter on purpose: a flat navy
         slab is never dressed up with a fake photo. --}}
    {{-- overflow-clip, not hidden: the expand stage below is sticky, and
         an overflow-hidden ancestor would stop it sticking. --}}
    <section class="relative overflow-clip bg-surface-dark text-on-dark" data-header-theme="dark" data-project-hero>
        <div class="site-container relative">
            <div class="{{ $cover ? 'pt-24 pb-6 md:pt-28 md:pb-8' : 'pt-14 pb-10 md:pt-20 md:pb-12 max-w-3xl' }}" data-reveal>
                <div class="hidden md:block">
                    <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />
                </div>

                <p class="mt-8">
                    <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-on-dark transition-colors hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <span aria-hidden="true">‹</span> All projects
                    </a>
                </p>

                <p class="mt-6 flex flex-wrap items-center gap-3{{ $cover ? ' mx-auto max-w-3xl justify-center' : '' }}">
                    <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-surface px-3.5 text-[11px] font-bold tracking-[0.08em] text-ink uppercase">
                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
                        {{ $project->project_status->label() }}
                    </span>
                    @if ($project->category)
                        <span class="text-xs font-semibold tracking-[0.18em] text-on-dark-muted uppercase">{{ $project->category->name }}</span>
                    @endif
                    @if ($project->code)
                        <span class="text-xs tracking-[0.08em] text-on-dark-muted uppercase">Ref. {{ $project->code }}</span>
                    @endif
                </p>

                <h1 class="projects-era__hero-title mt-5 font-normal text-balance{{ $cover ? ' mx-auto max-w-3xl text-center' : '' }}" data-word-reveal aria-label="{{ $project->name }}"><span class="block">@foreach (preg_split('/\s+/', $project->name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 340 + $loop->index * 70 }}ms">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span></h1>

                @if ($locationLines !== [])
                    <p class="mt-5 flex max-w-xl items-start gap-2 text-lg leading-8 text-on-dark-muted{{ $cover ? ' mx-auto justify-center' : '' }}">
                        <svg class="mt-1.5 h-5 w-5 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span class="text-center">{{ implode(' · ', $locationLines) }}</span>
                    </p>
                @endif

                <div class="mt-8 flex flex-wrap items-center gap-3{{ $cover ? ' mx-auto max-w-3xl justify-center' : '' }}">
                    <a href="#enquire" class="projects-era__btn projects-era__btn--solid-light">
                        <span class="projects-era__btn-fill" aria-hidden="true"></span>
                        <span class="projects-era__btn-label">
                            <span>Enquire</span>
                            <span aria-hidden="true">Enquire</span>
                        </span>
                    </a>
                </div>

                @if ($firstBrochure || $firstPlanDocument || $firstPlan)
                    <div class="project-detail__downloads mt-4 flex flex-wrap items-center gap-2.5{{ $cover ? ' mx-auto max-w-3xl justify-center' : '' }}">
                        @if ($brochures->count() > 1)
                            <div class="project-detail__download relative" data-dropdown>
                                <button
                                    type="button"
                                    data-dropdown-toggle
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    class="projects-era__btn projects-era__btn--light projects-era__btn--sm"
                                >
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>Download Brochure</span>
                                        <span aria-hidden="true">Download Brochure</span>
                                    </span>
                                    <span class="project-detail__download-short">Brochure</span>
                                    <svg class="projects-era__btn-chevron h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="absolute top-full left-0 z-40 mt-2 hidden w-72 max-w-[80vw] border border-line bg-surface py-1.5 text-ink shadow-[0_18px_38px_-18px_rgb(11_21_49/0.35)]" data-dropdown-menu role="menu">
                                    @foreach ($brochures as $brochure)
                                        <a
                                            href="{{ $resolver->url($brochure) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            role="menuitem"
                                            class="flex items-baseline justify-between gap-3 px-4 py-2.5 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
                                        >
                                            <span class="min-w-0 truncate text-sm font-medium text-ink">{{ $brochure->title ?: $brochure->original_name }}</span>
                                            <span class="shrink-0 text-xs text-muted">PDF · {{ $brochure->formattedSize() }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @elseif ($firstBrochure)
                            <a
                                href="{{ $resolver->url($firstBrochure) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="project-detail__download projects-era__btn projects-era__btn--light projects-era__btn--sm"
                            >
                                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                <span class="projects-era__btn-label">
                                    <span>Download Brochure</span>
                                    <span aria-hidden="true">Download Brochure</span>
                                </span>
                                <span class="project-detail__download-short">Brochure</span>
                            </a>
                        @endif
                        @if (($firstPlanDocument || $firstPlan) && ($brochures->count() > 0 || $firstBrochure))
                            <span aria-hidden="true" class="project-detail__download-sep">·</span>
                        @endif
                        @if ($floorPlanDocuments->count() > 1)
                            <div class="project-detail__download relative" data-dropdown>
                                <button
                                    type="button"
                                    data-dropdown-toggle
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    class="projects-era__btn projects-era__btn--light projects-era__btn--sm"
                                >
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>Download Floor Plans</span>
                                        <span aria-hidden="true">Download Floor Plans</span>
                                    </span>
                                    <span class="project-detail__download-short">Floor plans</span>
                                    <svg class="projects-era__btn-chevron h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="absolute top-full left-0 z-40 mt-2 hidden w-72 max-w-[80vw] border border-line bg-surface py-1.5 text-ink shadow-[0_18px_38px_-18px_rgb(11_21_49/0.35)]" data-dropdown-menu role="menu">
                                    @foreach ($floorPlanDocuments as $planDocument)
                                        <a
                                            href="{{ $resolver->url($planDocument) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            role="menuitem"
                                            class="flex items-baseline justify-between gap-3 px-4 py-2.5 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
                                        >
                                            <span class="min-w-0 truncate text-sm font-medium text-ink">{{ $planDocument->title ?: $planDocument->original_name }}</span>
                                            <span class="shrink-0 text-xs text-muted">PDF · {{ $planDocument->formattedSize() }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @elseif ($firstPlanDocument || $firstPlan)
                            <a
                                href="{{ $resolver->url($firstPlanDocument ?? $firstPlan) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="project-detail__download projects-era__btn projects-era__btn--light projects-era__btn--sm"
                            >
                                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                <span class="projects-era__btn-label">
                                    <span>Download Floor Plans</span>
                                    <span aria-hidden="true">Download Floor Plans</span>
                                </span>
                                <span class="project-detail__download-short">Floor plans</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if (! $cover && $heroFacts !== [])
                    <dl class="project-detail__hero-facts mt-10 flex flex-wrap gap-x-8 gap-y-5 border-t border-white/15 pt-6">
                        @foreach ($heroFacts as $fact)
                            <div>
                                <dt class="text-[11px] font-semibold tracking-[0.16em] text-on-dark-muted uppercase">{{ $fact['label'] }}</dt>
                                <dd class="mt-1.5 font-serif text-lg text-on-dark">{{ $fact['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>

        @if ($cover)
            <div class="project-hero-expand" data-hero-expand>
                <div class="project-hero-expand__stage">
                    <div class="project-hero-expand__frame">
                        <div class="project-hero-expand__media">
                            <x-ui.image
                                :media="$cover"
                                :alt="''"
                                loading="eager"
                                fetchpriority="high"
                                sizes="100vw"
                                :placeholder="false"
                                data-hero-photo
                                class="hero-photo h-full w-full object-cover object-[50%_50%]"
                            />
                        </div>
                        <div class="project-hero-expand__shade absolute inset-0 bg-gradient-to-t from-surface-dark/85 via-surface-dark/25 to-transparent" aria-hidden="true"></div>
                        <div class="project-hero-expand__caption absolute inset-x-0 bottom-0">
                            <div class="site-container pb-10 md:pb-14">
                                @if (filled($captionLocation))
                                    <p class="text-xs font-semibold tracking-[0.18em] text-on-dark uppercase" aria-hidden="true">{{ $captionLocation }}</p>
                                @endif
                                <p class="project-hero-expand__caption-name mt-3" aria-hidden="true">{{ $project->name }}</p>
                                <p class="mt-4 flex flex-wrap items-center gap-3" aria-hidden="true">
                                    <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-surface px-3.5 text-[11px] font-bold tracking-[0.08em] text-ink uppercase">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
                                        {{ $project->project_status->label() }}
                                    </span>
                                    @if ($project->category)
                                        <span class="text-xs font-semibold tracking-[0.18em] text-on-dark uppercase">{{ $project->category->name }}</span>
                                    @endif
                                </p>
                                <a href="#enquire" class="projects-era__btn projects-era__btn--solid-light mt-6">
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>Enquire</span>
                                        <span aria-hidden="true">Enquire</span>
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($heroFacts !== [])
                <div class="site-container relative pb-12 md:pb-16">
                    <dl class="project-detail__hero-facts mt-10 flex flex-wrap gap-x-8 gap-y-5 border-t border-white/15 pt-6">
                        @foreach ($heroFacts as $fact)
                            <div>
                                <dt class="text-[11px] font-semibold tracking-[0.16em] text-on-dark-muted uppercase">{{ $fact['label'] }}</dt>
                                <dd class="mt-1.5 font-serif text-lg text-on-dark">{{ $fact['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        @endif
    </section>

    <nav aria-label="On this page" class="sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="site-container no-scrollbar flex items-center gap-1 overflow-x-auto py-2">
            @foreach ($navItems as $item)
                <a
                    href="#{{ $item['id'] }}"
                    data-nav-link="{{ $item['id'] }}"
                    class="project-nav-link inline-flex min-h-10 shrink-0 items-center px-3 text-sm font-medium whitespace-nowrap text-ink-soft transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
            <a href="#enquire" class="projects-era__btn projects-era__btn--sm ml-auto hidden shrink-0 sm:inline-flex">
                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                <span class="projects-era__btn-label">
                    <span>Enquire</span>
                    <span aria-hidden="true">Enquire</span>
                </span>
            </a>
        </div>
    </nav>

    @if ($hasOverview || $hasFacts)
        <section id="overview" aria-labelledby="project-overview-heading" class="project-detail__overview scroll-mt-36" data-reveal>
            <div class="site-container">
                <div class="project-detail__overview-split">
                    <div class="project-detail__overview-left">
                        <p data-reveal="blur" id="project-overview-heading" class="project-detail__eyebrow">Overview</p>
                        <div class="h-8" aria-hidden="true"></div>
                        <div class="project-detail__overview-line" aria-hidden="true"></div>
                    </div>

                    <div class="project-detail__overview-right space-y-10">
                        @if (filled($project->tagline))
                            <h2 class="project-detail__title">{{ $project->tagline }}</h2>
                        @endif

                        @if (filled($project->short_description))
                            <p class="project-detail__overview-lead">{{ $project->short_description }}</p>
                        @endif

                        @if ($hasHighlights)
                            <div class="project-detail__highlights">
                                <h3 class="project-detail__highlights-title">Highlights</h3>
                                <ul class="project-detail__highlights-list">
                                    @foreach ($highlights as $highlight)
                                        <li><span class="project-detail__highlights-dot" aria-hidden="true"></span><span class="project-detail__highlights-text">{{ $highlight }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (filled($project->detailed_description))
                            <div class="page__content max-w-3xl">
                                {!! $project->renderedDescription() !!}
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </section>

        @if ($hasFacts)
            <section id="at-a-glance" aria-labelledby="project-ataglance-heading" class="project-detail__ataglance scroll-mt-36" data-reveal>
                <div class="site-container">
                    <div class="project-detail__ataglance-grid">
                        <div class="project-detail__ataglance-left">
                            <p data-reveal="blur" class="project-detail__ataglance-eyebrow">At A Glance</p>
                            <h2 data-reveal="blur" id="project-ataglance-heading" class="project-detail__ataglance-title">PROJECT<br>DETAILS</h2>
                        </div>

                        <dl class="project-detail__ataglance-facts">
                            @foreach ($keyFacts as $row)
                                <div class="project-detail__ataglance-fact">
                                    <dt>{{ $row['label'] }}</dt>
                                    <dd>{{ $row['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            </section>
        @endif
    @endif

    @if ($gallery->isNotEmpty() || $standalonePlans->isNotEmpty() || $hasVideo)
        <section id="gallery" aria-labelledby="project-gallery-heading" class="project-detail__gallery-section scroll-mt-36" data-reveal>
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p data-reveal="blur" class="project-detail__eyebrow">Gallery</p>
                        <h2 data-reveal="blur" id="project-gallery-heading" class="project-detail__title mt-3">See the project</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($hasVideo)
                            <a
                                href="{{ $project->video_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="projects-era__btn projects-era__btn--sm"
                            >
                                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                <span class="projects-era__btn-label">
                                    <span>Watch the project film</span>
                                    <span aria-hidden="true">Watch the project film</span>
                                </span>
                            </a>
                        @endif
                        @if ($gallery->count() > 1)
                            <p class="text-sm text-muted tabular-nums sm:hidden"><span data-gallery-counter>1</span> / {{ $gallery->count() }}</p>
                        @endif
                        @if ($gallery->count() > 1)
                            <button
                                type="button"
                                data-lightbox-index="0"
                                class="projects-era__btn projects-era__btn--sm"
                            >
                                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                <span class="projects-era__btn-label">
                                    <span>View all {{ $gallery->count() }} photos</span>
                                    <span aria-hidden="true">View all {{ $gallery->count() }} photos</span>
                                </span>
                            </button>
                        @endif
                    </div>
                </div>

                @if ($gallery->isNotEmpty())
                    @php($galleryCount = $gallery->count())
                    <div
                        data-gallery-track
                        class="project-detail__gallery no-scrollbar -mx-6 mt-7 flex snap-x snap-mandatory overflow-x-auto px-6 sm:mx-0 sm:px-0"
                    >
                        @foreach ($gallery as $image)
                            {{-- A small gallery fills its block instead of
                                leaving the mosaic's empty cells: one photo
                                takes the whole row, two split it evenly,
                                three take the feature tile plus two stacked
                                tiles. Four or more keep the six-tile rhythm. --}}
                            @php($gallerySpan = match (true) {
                                $galleryCount === 1 => 'sm:col-span-4 sm:row-span-2',
                                $galleryCount === 2 => 'sm:col-span-2 sm:row-span-2',
                                $galleryCount === 3 && $loop->index === 0 => 'sm:col-span-2 sm:row-span-2',
                                $galleryCount === 3 => 'sm:col-span-2',
                                $loop->index % 6 === 0 => 'sm:col-span-2 sm:row-span-2',
                                $loop->index % 6 > 2 => 'sm:col-span-2',
                                default => '',
                            })
                            <figure class="relative w-full shrink-0 snap-center overflow-hidden bg-surface-subtle sm:w-auto {{ $gallerySpan }}{{ $loop->first ? ' project-detail__gallery-feature' : '' }}">
                                <a
                                    href="{{ $resolver->url($image) }}"
                                    data-lightbox
                                    data-caption="{{ $image->title }}"
                                    class="block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent sm:aspect-auto sm:h-full"
                                    aria-label="View gallery image{{ filled($image->title) ? ': '.$image->title : '' }}"
                                >
                                    <x-ui.image
                                        :media="$image"
                                        :alt="$image->displayAlt() ?? $project->name"
                                        sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
                                        class="h-full w-full object-cover"
                                    />
                                </a>

                                @if (filled($image->title))
                                    <figcaption class="project-detail__gallery-caption absolute inset-x-0 bottom-0 bg-gradient-to-t from-surface-dark/70 to-transparent px-3 pt-8 pb-2.5 text-sm text-white">{{ $image->title }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @endif

                @if ($standalonePlans->isNotEmpty())
                    <div id="floor-plans" class="mt-10 scroll-mt-36">
                        <h3 id="project-floor-plans-heading" class="font-serif text-2xl font-normal">Floor plans</h3>

                        <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                            @foreach ($standalonePlans as $plan)
                                <figure class="overflow-hidden border border-line bg-surface-subtle">
                                    <a
                                        href="{{ $resolver->url($plan) }}"
                                        data-lightbox
                                        data-caption="{{ $plan->title }}"
                                        class="block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
                                        aria-label="View floor plan{{ filled($plan->title) ? ': '.$plan->title : '' }}"
                                    >
                                        <x-ui.image
                                            :media="$plan"
                                            :alt="$plan->displayAlt() ?? $project->name.' floor plan'"
                                            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 50vw, 33vw"
                                            class="h-full w-full object-contain"
                                        />
                                    </a>

                                    @if (filled($plan->title))
                                        <figcaption class="px-3 py-2 text-sm text-muted">{{ $plan->title }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($unitTypes !== [])
        <section id="unit-types" aria-labelledby="project-unit-types-heading" class="project-detail__unit-types-section scroll-mt-36" data-reveal>
            <div class="site-container">
                <h2 data-reveal="blur" id="project-unit-types-heading" class="project-detail__title">Choose the layout that fits your family</h2>
                <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Every type can be seen in person on a site visit.</p>

                <div data-unit-tabs>
                    @if (count($unitTypes) > 1)
                        <div class="no-scrollbar -mx-6 mt-8 flex gap-2 overflow-x-auto px-6 sm:mx-0 sm:px-0" role="tablist" aria-label="Unit types">
                            @foreach ($unitTypes as $type)
                                <button
                                    type="button"
                                    role="tab"
                                    id="unit-tab-{{ $loop->index }}"
                                    aria-controls="unit-panel-{{ $loop->index }}"
                                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                    data-unit-tab="{{ $loop->index }}"
                                    class="unit-tab shrink-0 px-4 py-2.5 text-sm font-medium whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent {{ $loop->first ? 'is-active' : '' }}"
                                >{{ $type['name'] }}@if ($type['bedrooms'] !== null && ! Str::contains(Str::lower($type['name']), 'bed'))<span class="opacity-75"> · {{ $type['bedrooms'] }} Bed</span>@endif</button>
                            @endforeach
                        </div>
                    @endif

                    <div class="{{ count($unitTypes) > 1 ? 'mt-6' : 'mt-8' }} space-y-6">
                        @foreach ($unitTypes as $type)
                            <article
                                role="tabpanel"
                                id="unit-panel-{{ $loop->index }}"
                                aria-labelledby="unit-tab-{{ $loop->index }}"
                                data-unit-panel="{{ $loop->index }}"
                                class="border border-line bg-surface"
                            >
                                <div class="grid lg:grid-cols-[minmax(0,1fr)_300px]">
                                    @if ($type['planMedia'])
                                        <a
                                            href="{{ $resolver->url($type['planMedia']) }}"
                                            data-lightbox
                                            data-caption="{{ $type['name'] }} — floor plan"
                                            class="block aspect-[4/3] w-full overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent lg:max-h-[560px]"
                                            aria-label="View the {{ $type['name'] }} floor plan"
                                        >
                                            <x-ui.image
                                                :media="$type['planMedia']"
                                                :alt="$type['planMedia']->displayAlt() ?? $type['name'].' floor plan'"
                                                sizes="(max-width: 1024px) 100vw, 40vw"
                                                fit="contain"
                                                class="h-full w-full object-contain"
                                            />
                                        </a>
                                    @else
                                        <div class="flex aspect-[4/3] w-full flex-col items-center justify-center gap-2.5 bg-surface-subtle px-6 text-center lg:max-h-[560px]">
                                            <svg class="h-9 w-9 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="1"/><path d="M3 9h18M9 21V9"/></svg>
                                            <p class="text-xs font-medium tracking-[0.08em] text-muted uppercase">Floor plan available on request</p>
                                        </div>
                                    @endif

                                    <div class="flex flex-col p-5 sm:p-6 lg:border-l lg:border-line">
                                        <h3 class="font-serif text-2xl font-normal">{{ $type['name'] }}</h3>

                                        <dl class="mt-5 space-y-2.5 text-sm">
                                            @if ($type['bedrooms'] !== null)
                                                <div class="flex items-baseline justify-between gap-4">
                                                    <dt class="text-muted">Bedrooms</dt>
                                                    <dd class="font-medium text-ink">{{ $type['bedrooms'] }}</dd>
                                                </div>
                                            @endif
                                            @if ($type['bathrooms'] !== null)
                                                <div class="flex items-baseline justify-between gap-4">
                                                    <dt class="text-muted">Bathrooms</dt>
                                                    <dd class="font-medium text-ink">{{ $type['bathrooms'] }}</dd>
                                                </div>
                                            @endif
                                            @if ($type['size'])
                                                <div class="flex items-baseline justify-between gap-4">
                                                    <dt class="text-muted">Size</dt>
                                                    <dd class="font-medium text-ink">{{ $type['size'] }}</dd>
                                                </div>
                                            @endif
                                        </dl>

                                        @if ($type['note'])
                                            <p class="mt-4 text-sm leading-6 text-muted">{{ $type['note'] }}</p>
                                        @endif

                                        <p class="mt-auto pt-6">
                                            <a href="#enquire" class="text-sm font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                                Enquire about this type
                                            </a>
                                        </p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- The Availability / Payment plan wrapper only renders when at
         least one of them has content: an empty wrapper is 64px of
         blank white padding between the tint Unit Types band and the
         cream Specifications band. --}}
    @if ($hasAvailability || $paymentPlan !== [])
    <div class="site-container pb-12 md:pb-16">
        @if ($hasAvailability)
            <section id="available" aria-labelledby="project-available-heading" class="mt-14 scroll-mt-36 md:mt-20" data-reveal>
                <h2 data-reveal="blur" id="project-available-heading" class="project-detail__title">What is available now</h2>
                <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Each row is one floor or space with its type, area and status, as listed by the sales team.</p>

                <div class="project-detail__avail-table-wrap mt-8 hidden md:block">
                    <table class="project-detail__avail-table">
                        <thead>
                            <tr>
                                <th scope="col">Floor</th>
                                <th scope="col">Space / Unit</th>
                                <th scope="col">Type</th>
                                <th scope="col">Area</th>
                                <th scope="col">Status</th>
                                <th scope="col">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($availabilityRows as $row)
                                <tr>
                                    <td>{{ $row['floor'] !== '' ? $row['floor'] : '—' }}</td>
                                    <td>{{ $row['unit'] !== '' ? $row['unit'] : '—' }}</td>
                                    <td>{{ $row['type'] !== '' ? $row['type'] : '—' }}</td>
                                    <td>{{ $row['area'] !== '' ? $row['area'] : '—' }}</td>
                                    <td>
                                        @if ($row['status'] !== '')
                                            <span class="project-detail__avail-pill {{ match (mb_strtolower($row['status'])) { 'available' => 'project-detail__avail-pill--available', 'sold' => 'project-detail__avail-pill--sold', 'rented' => 'project-detail__avail-pill--rented', default => 'project-detail__avail-pill--other', } }}">{{ $row['status'] }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $row['price'] !== '' ? $row['price'] : 'Price on request' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="project-detail__avail-cards mt-8 space-y-3 md:hidden">
                    @foreach ($availabilityRows as $row)
                        <li class="border border-line bg-surface-subtle p-4">
                            <dl class="space-y-2 text-sm">
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Floor</dt>
                                    <dd class="font-medium text-ink">{{ $row['floor'] !== '' ? $row['floor'] : '—' }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Space / Unit</dt>
                                    <dd class="font-medium text-ink">{{ $row['unit'] !== '' ? $row['unit'] : '—' }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Type</dt>
                                    <dd class="font-medium text-ink">{{ $row['type'] !== '' ? $row['type'] : '—' }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Area</dt>
                                    <dd class="font-medium text-ink">{{ $row['area'] !== '' ? $row['area'] : '—' }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Status</dt>
                                    <dd class="font-medium text-ink">
                                        @if ($row['status'] !== '')
                                            <span class="project-detail__avail-pill {{ match (mb_strtolower($row['status'])) { 'available' => 'project-detail__avail-pill--available', 'sold' => 'project-detail__avail-pill--sold', 'rented' => 'project-detail__avail-pill--rented', default => 'project-detail__avail-pill--other', } }}">{{ $row['status'] }}</span>
                                        @else
                                            —
                                        @endif
                                    </dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Price</dt>
                                    <dd class="font-medium text-ink">{{ $row['price'] !== '' ? $row['price'] : 'Price on request' }}</dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-5 max-w-3xl text-sm leading-6 text-muted">Availability changes as sales are confirmed — ask the sales team to confirm the current status of any floor or space before booking.</p>
                <p class="mt-6">
                    <a href="#enquire" class="projects-era__btn projects-era__btn--outline">
                        <span class="projects-era__btn-fill" aria-hidden="true"></span>
                        <span class="projects-era__btn-label">
                            <span>Enquire about availability</span>
                            <span aria-hidden="true">Enquire about availability</span>
                        </span>
                    </a>
                </p>
            </section>
        @endif

        @if ($paymentPlan !== [])
            <section id="payment-plan" aria-labelledby="project-payment-heading" class="mt-14 scroll-mt-36 md:mt-20" data-reveal>
                <div class="project-detail__pay-band">
                    <p class="project-detail__eyebrow project-detail__eyebrow--on-dark">Payment plan</p>
                    <h2 data-reveal="blur" id="project-payment-heading" class="project-detail__title project-detail__title--on-dark mt-3">Pay as the building rises</h2>
                    <p class="mt-3 max-w-2xl text-[15px] leading-7 text-on-dark-muted">The sales team confirms the exact schedule for your unit before booking.</p>

                    @php($allPercents = collect($paymentPlan)->every(fn ($stage) => $stage['percent'] !== null))

                    @if ($allPercents)
                        <div class="project-detail__pay-bar" role="img" aria-label="Payment split: {{ collect($paymentPlan)->map(fn ($stage) => $stage['percent'].'% '.$stage['label'])->implode(', ') }}">
                            @foreach ($paymentPlan as $stage)
                                <span style="width: {{ $stage['percent'] }}%"></span>
                            @endforeach
                        </div>
                    @endif

                    <ol class="project-detail__pay-stages">
                        @foreach ($paymentPlan as $stage)
                            <li @if ($allPercents) style="flex: 0 0 {{ $stage['percent'] }}%" @endif>
                                @if ($stage['percent'] !== null)
                                    <p class="project-detail__pay-pct">{{ $stage['percent'] }}%</p>
                                @endif
                                <p class="mt-1.5 text-[15px] font-medium text-on-dark">{{ $stage['label'] }}</p>
                                @if ($stage['note'])
                                    <p class="mt-1 text-sm leading-6 text-on-dark-muted">{{ $stage['note'] }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

    </div>
    @endif

    {{-- Specifications and Amenities are full-width bands (cream, then
         tint) like the Overview and Gallery bands above, so the
         container closes here and reopens after them. --}}
    @if ($specifications !== [] || $specExtraFacts !== [])
        <section id="specifications" aria-labelledby="project-specifications-heading" class="project-detail__specs-band scroll-mt-36" data-reveal>
            <div class="site-container">
                <p data-reveal="blur" class="project-detail__eyebrow">Specifications</p>
                <h2 data-reveal="blur" id="project-specifications-heading" class="project-detail__title mt-3">Built to last</h2>

                <div class="project-detail__spec-cols">
                    @foreach ($specifications as $group)
                        <div class="project-detail__spec-group">
                            @if ($group['group'] !== '')
                                <h3>{{ $group['group'] }}</h3>
                            @endif

                            <dl>
                                @foreach ($group['items'] as $item)
                                    <div class="project-detail__spec-row">
                                        <dt>{{ $item['label'] }}</dt>
                                        <dd>{{ $item['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                    @if ($specExtraFacts !== [])
                        <div class="project-detail__spec-group">
                            <h3>Project facts</h3>

                            <dl>
                                @foreach ($specExtraFacts as $row)
                                    <div class="project-detail__spec-row">
                                        <dt>{{ $row['label'] }}</dt>
                                        <dd>{{ $row['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($amenities->isNotEmpty())
        <section id="amenities" aria-labelledby="project-amenities-heading" class="project-detail__amenities-band scroll-mt-36" data-reveal>
            <div class="site-container">
                <p data-reveal="blur" class="project-detail__eyebrow">Amenities</p>
                <h2 data-reveal="blur" id="project-amenities-heading" class="project-detail__title mt-3">Everything within reach</h2>

                <ul class="project-detail__amenities-grid">
                    @foreach ($amenities as $amenity)
                        @php($icon = \App\Support\Amenities\AmenityIcon::fromStored($amenity->icon))
                        @php($customIcon = $amenity->customIconMedia)
                        <li class="project-detail__amenity" data-reveal style="transition-delay: {{ min($loop->index, 5) * 60 }}ms">
                            @if ($customIcon && $customIcon->isPublic() && $customIcon->isImage())
                                <span class="project-detail__amenity-chip">
                                    <img
                                        src="{{ $resolver->url($customIcon, 'thumb') }}"
                                        alt=""
                                        class="h-6 w-6 rounded object-cover"
                                        aria-hidden="true"
                                    >
                                </span>
                            @elseif ($icon)
                                <span class="project-detail__amenity-chip">
                                    <svg
                                        class="h-[22px] w-[22px]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                        focusable="false"
                                    >
                                        {!! $icon->svgBody() !!}
                                    </svg>
                                </span>
                            @endif
                            <p class="project-detail__amenity-name">{{ $amenity->name }}</p>
                            @if (filled($amenity->description))
                                <p class="project-detail__amenity-desc">{{ $amenity->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Same rule as the Availability wrapper above: the late-sections
         wrapper only renders when at least one of the beat, progress,
         location, related or pager blocks has content, so a project
         with none of them gets no blank white band before Enquire. --}}
    @if (($beat ?? null) !== null || $report !== null || $locationLines !== [] || $relatedProjects->isNotEmpty() || ($previous ?? null) !== null || ($next ?? null) !== null)
    <div class="site-container pb-12 md:pb-16">

        @if (($beat ?? null) !== null)
            <figure class="project-detail__beat mt-14 md:mt-20" data-reveal>
                <div class="aspect-[16/9] overflow-hidden bg-surface-subtle">
                    <x-ui.image
                        :media="$beat"
                        :alt="$beat->displayAlt() ?? $project->name"
                        sizes="100vw"
                        class="h-full w-full object-cover"
                    />
                </div>
                <figcaption class="site-container mt-3 text-[13px] text-muted">{{ $beatCaption }}</figcaption>
            </figure>
        @endif

        @if ($report !== null)
            <section id="progress" aria-labelledby="project-progress-heading" class="mt-14 scroll-mt-36 md:mt-20" data-reveal>
                <p data-reveal="blur" class="project-detail__eyebrow">Construction progress</p>
                <h2 data-reveal="blur" id="project-progress-heading" class="project-detail__title mt-3">Construction progress</h2>

                <div class="project-detail__progress-box">
                    <x-project.progress-summary :report="$report" :project="$project" />

                    @if ($report->workItems->isNotEmpty())
                        <div class="project-detail__progress-items">
                            <h3>Latest work</h3>
                            <dl>
                                @foreach ($report->workItems->take(3) as $item)
                                    <div class="project-detail__progress-row">
                                        <dt>{{ $item['name'] }}</dt>
                                        <dd>{{ $item['percentage'] }}%</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    <div class="project-detail__progress-cta">
                        <a href="{{ route('projects.construction-progress', ['slug' => $project->slug]) }}" class="projects-era__btn projects-era__btn--outline">
                            <span class="projects-era__btn-fill" aria-hidden="true"></span>
                            <span class="projects-era__btn-label">
                                <span>View construction progress</span>
                                <span aria-hidden="true">View construction progress</span>
                            </span>
                        </a>
                    </div>
                </div>
            </section>
        @endif

        @if ($locationLines !== [])
            <section id="location" aria-labelledby="project-location-heading" class="mt-14 scroll-mt-36 md:mt-20" data-reveal>
                <p data-reveal="blur" class="project-detail__eyebrow">Location</p>
                <h2 data-reveal="blur" id="project-location-heading" class="project-detail__title mt-3">Location</h2>

                <div class="mt-7 grid gap-8 lg:grid-cols-[minmax(0,1fr)_280px]">
                    <div>
                        <address class="not-italic text-[15px] leading-7 text-ink">
                            @foreach ($locationLines as $line)
                                <span class="block">{{ $line }}</span>
                            @endforeach
                        </address>

                        @if ($project->hasCoordinates())
                            <div class="project-detail__map-box mt-5">
                                <iframe
                                    title="Map of {{ $project->name }}"
                                    src="https://www.google.com/maps?q={{ $mapQuery }}&output=embed"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    allowfullscreen
                                ></iframe>
                            </div>
                            <p class="mt-3 text-sm">
                                <a
                                    href="https://www.google.com/maps?q={{ $mapQuery }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                >
                                    Open in Google Maps
                                </a>
                            </p>
                        @elseif ($mapFallbackQuery)
                            <div class="mt-5 border border-line bg-surface-subtle p-5">
                                <p class="text-sm leading-6 text-muted">The map loads from the project saved coordinates. No coordinates are saved for this project yet, so the address above is the way to find it.</p>
                                <p class="mt-3 text-sm">
                                    <a
                                        href="https://www.google.com/maps?q={{ $mapFallbackQuery }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                        Open in Google Maps
                                    </a>
                                </p>
                            </div>
                        @endif
                    </div>

                    @if ($landmarks !== [])
                        <div>
                            <h3 class="text-sm font-semibold tracking-[0.12em] text-muted uppercase">Nearby</h3>
                            <ul class="mt-4 divide-y divide-line border-y border-line">
                                @foreach ($landmarks as $landmark)
                                    <li class="flex items-baseline justify-between gap-3 py-2.5">
                                        <span class="text-sm text-ink">{{ $landmark['name'] }}</span>
                                        @if ($landmark['distance'])
                                            <span class="shrink-0 text-sm text-muted">{{ $landmark['distance'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($relatedProjects->isNotEmpty())
            <section aria-labelledby="related-projects-heading" class="mt-16 border-t border-line pt-12 md:mt-20" data-reveal>
                <p data-reveal="blur" class="project-detail__eyebrow">More projects</p>
                <h2 data-reveal="blur" id="related-projects-heading" class="project-detail__title mt-3">You may also like</h2>

                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                    @foreach ($relatedProjects as $related)
                        @include('projects.partials.card', ['project' => $related])
                    @endforeach
                </div>
            </section>
        @endif

        @if (($previous ?? null) !== null || ($next ?? null) !== null)
            <nav class="project-detail__pager{{ (($previous ?? null) === null || ($next ?? null) === null) ? ' project-detail__pager--single' : '' }} mt-16 md:mt-20" aria-label="More projects">
                @if (($previous ?? null) !== null)
                    <div class="project-detail__pager-side">
                        <a href="{{ $previous->publicUrl() }}">
                            <span class="project-detail__pager-label">‹ Previous project</span>
                            <span class="project-detail__pager-name">{{ $previous->name }}</span>
                        </a>
                    </div>
                @endif
                <a href="{{ route('projects.index') }}" class="project-detail__pager-all">All projects</a>
                @if (($next ?? null) !== null)
                    <div class="project-detail__pager-side project-detail__pager-side--next">
                        <a href="{{ $next->publicUrl() }}">
                            <span class="project-detail__pager-label">Next project ›</span>
                            <span class="project-detail__pager-name">{{ $next->name }}</span>
                        </a>
                    </div>
                @endif
            </nav>
        @endif
    </div>
    @endif

    {{-- Enquiry band: the dark closing band replaces both the old
         sticky enquiry aside and the generic quick-contact band. The
         price sentence lives only here, and the reply-time promise is
         deliberately absent — it is unconfirmed, so it is not printed
         anywhere on this page. --}}
    <section id="enquire" class="project-detail__enquiry-band scroll-mt-36" data-reveal>
        <div class="site-container">
            <div class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-16">
                <div>
                    <p class="project-detail__eyebrow project-detail__eyebrow--on-dark">Enquire</p>
                    <h2 class="project-detail__title project-detail__title--on-dark mt-3">Speak with our<br>sales team</h2>
                    <p class="mt-4 max-w-md text-[17px] leading-7 text-on-dark-muted">Enquire about {{ $project->name }} — pricing is confirmed by the sales team.</p>

                    @if ($phoneHref || $settings->whatsappUrl())
                        <div class="mt-7 flex flex-wrap gap-3">
                            @if ($phoneHref)
                                <a href="tel:{{ $phoneHref }}" class="projects-era__btn projects-era__btn--solid-light">
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>Call {{ $contact['phone'] }}</span>
                                        <span aria-hidden="true">Call {{ $contact['phone'] }}</span>
                                    </span>
                                </a>
                            @endif
                            @if ($settings->whatsappUrl())
                                <a href="{{ $settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.') }}" target="_blank" rel="noopener noreferrer" class="cta-era__btn">
                                    <span class="cta-era__btn-fill" aria-hidden="true"></span>
                                    <span class="cta-era__btn-label">
                                        <span>WhatsApp</span>
                                        <span aria-hidden="true">WhatsApp</span>
                                    </span>
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($enquiryDocuments !== [])
                        <div class="project-detail__docs mt-10 border-t border-white/25 pt-6">
                            <h3 class="text-[11px] font-semibold tracking-[0.18em] text-on-dark-muted uppercase">Documents</h3>
                            <ul class="mt-3">
                                @foreach ($enquiryDocuments as $document)
                                    <li>
                                        <a
                                            href="{{ $document['url'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="flex items-baseline justify-between gap-3 border-b border-white/20 py-2.5 text-sm font-medium text-on-dark transition-colors hover:text-brand-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                        >
                                            <span>{{ $document['label'] }}</span>
                                            <span class="shrink-0 text-xs text-on-dark-muted">{{ $document['meta'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="bg-era-cream p-6 text-ink shadow-[0_24px_64px_rgb(4_10_30/0.45)] sm:p-8">
                    <h2 class="font-serif text-2xl font-normal">Send an enquiry</h2>
                    <p class="mt-2 text-sm leading-6 text-muted">Tell us what you are looking for — the sales team confirms availability and pricing for your unit.</p>

                    <div>
                        @include('enquiries.form', ['enquiryProject' => $project, 'sourcePage' => $project->publicUrl(), 'bare' => true])
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($phoneHref)
        <div class="project-detail__mobile-bar" data-mobile-bar>
            <a href="tel:{{ $phoneHref }}" class="projects-era__btn projects-era__btn--outline">Call</a>
            <a href="#enquire" class="projects-era__btn">
                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                <span class="projects-era__btn-label">
                    <span>Enquire</span>
                    <span aria-hidden="true">Enquire</span>
                </span>
            </a>
        </div>
    @else
        <div class="project-detail__mobile-bar" data-mobile-bar>
            <a href="#enquire" class="projects-era__btn">
                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                <span class="projects-era__btn-label">
                    <span>Enquire</span>
                    <span aria-hidden="true">Enquire</span>
                </span>
            </a>
        </div>
    @endif

    <dialog id="project-lightbox" data-lenis-prevent class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-surface-dark p-0 text-on-dark backdrop:bg-black/85" aria-label="Image viewer">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <p class="flex min-w-0 items-baseline gap-3">
                    <span class="shrink-0 text-xs text-on-dark-muted tabular-nums" data-lightbox-counter></span>
                    <span class="min-w-0 truncate text-sm text-on-dark" data-lightbox-caption></span>
                </p>
                <button type="button" data-lightbox-close class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/20 text-on-dark transition-colors hover:border-white/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" aria-label="Close image viewer">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="relative flex min-h-0 flex-1 items-center justify-center px-4 sm:px-24" data-lightbox-stage>
                <img data-lightbox-img src="" alt="" class="max-h-full max-w-full object-contain shadow-2xl transition-opacity duration-300">
                <button type="button" data-lightbox-prev class="absolute top-1/2 left-4 hidden h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-black/30 text-on-dark backdrop-blur transition-colors hover:border-white/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:inline-flex" aria-label="Previous image">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" data-lightbox-next class="absolute top-1/2 right-4 hidden h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-black/30 text-on-dark backdrop-blur transition-colors hover:border-white/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:inline-flex" aria-label="Next image">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>

            <div class="px-4 pt-3 pb-5 sm:px-6" data-lightbox-rail>
                <div class="no-scrollbar mx-auto flex max-w-3xl justify-start gap-2 overflow-x-auto sm:justify-center" data-lightbox-thumbs></div>
            </div>
        </div>
    </dialog>

    <script>
        (function () {
            var dialog = document.getElementById('project-lightbox');

            if (dialog && typeof dialog.showModal === 'function') {
                var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
                var img = dialog.querySelector('[data-lightbox-img]');
                var caption = dialog.querySelector('[data-lightbox-caption]');
                var counter = dialog.querySelector('[data-lightbox-counter]');
                var stage = dialog.querySelector('[data-lightbox-stage]');
                var thumbs = dialog.querySelector('[data-lightbox-thumbs]');
                var rail = dialog.querySelector('[data-lightbox-rail]');
                var current = 0;
                var thumbButtons = [];

                links.forEach(function (link, index) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'lightbox-thumb';
                    button.setAttribute('aria-label', 'View image ' + (index + 1));

                    var thumbImg = document.createElement('img');
                    thumbImg.src = link.getAttribute('href');
                    thumbImg.alt = '';
                    thumbImg.loading = 'lazy';
                    button.appendChild(thumbImg);

                    button.addEventListener('click', function () { show(index); });
                    thumbs.appendChild(button);
                    thumbButtons.push(button);
                });

                if (links.length === 1) {
                    rail.style.display = 'none';
                    dialog.querySelector('[data-lightbox-prev]').style.display = 'none';
                    dialog.querySelector('[data-lightbox-next]').style.display = 'none';
                }

                img.addEventListener('load', function () {
                    img.style.opacity = '1';
                });

                function show(index) {
                    current = (index + links.length) % links.length;
                    var link = links[current];
                    img.style.opacity = '0';
                    img.src = link.getAttribute('href');
                    if (img.complete) {
                        img.style.opacity = '1';
                    }
                    img.alt = link.getAttribute('aria-label') || '';
                    caption.textContent = link.getAttribute('data-caption') || '';
                    counter.textContent = (current + 1) + ' / ' + links.length;

                    thumbButtons.forEach(function (button, thumbIndex) {
                        button.classList.toggle('is-active', thumbIndex === current);
                    });

                    if (thumbButtons[current]) {
                        thumbButtons[current].scrollIntoView({ block: 'nearest', inline: 'center' });
                    }
                }

                function open(index) {
                    show(index);
                    dialog.showModal();
                    // Lenis smooth-scrolls the page by hijacking wheel
                    // events: stop it while the lightbox is open, or a
                    // wheel over the viewer scrolls the page underneath
                    // instead of the image. window.__lenis is null
                    // under reduced motion, where there is no Lenis.
                    // data-lenis-prevent (on the dialog) lets the thumb
                    // rail scroll natively, so the body lock below keeps
                    // the page behind it frozen.
                    window.__lenis?.stop();
                    document.body.setAttribute('data-lightbox-open', 'true');
                }

                // The close event fires on every close path (Close
                // button, backdrop click, Escape), so Lenis restarts
                // exactly when the viewer closes — a stuck-stopped
                // Lenis would freeze the whole page's scrolling.
                dialog.addEventListener('close', function () {
                    document.body.removeAttribute('data-lightbox-open');
                    window.__lenis?.start();
                });

                links.forEach(function (link, index) {
                    link.addEventListener('click', function (event) {
                        event.preventDefault();
                        open(index);
                    });
                });

                document.querySelectorAll('[data-lightbox-index]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        open(parseInt(button.getAttribute('data-lightbox-index'), 10) || 0);
                    });
                });

                dialog.querySelector('[data-lightbox-close]').addEventListener('click', function () { dialog.close(); });
                dialog.querySelector('[data-lightbox-prev]').addEventListener('click', function () { show(current - 1); });
                dialog.querySelector('[data-lightbox-next]').addEventListener('click', function () { show(current + 1); });

                stage.addEventListener('click', function (event) {
                    if (event.target === stage) {
                        dialog.close();
                    }
                });

                var touchX = null;

                stage.addEventListener('touchstart', function (event) {
                    touchX = event.changedTouches[0].clientX;
                }, { passive: true });

                stage.addEventListener('touchend', function (event) {
                    if (touchX === null) {
                        return;
                    }
                    var delta = event.changedTouches[0].clientX - touchX;
                    touchX = null;
                    if (Math.abs(delta) > 48) {
                        show(delta > 0 ? current - 1 : current + 1);
                    }
                }, { passive: true });

                dialog.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowLeft') {
                        show(current - 1);
                    }
                    if (event.key === 'ArrowRight') {
                        show(current + 1);
                    }
                });
            }

            var track = document.querySelector('[data-gallery-track]');
            var galleryCounter = document.querySelector('[data-gallery-counter]');

            if (track && galleryCounter) {
                var ticking = false;
                track.addEventListener('scroll', function () {
                    if (ticking) {
                        return;
                    }
                    ticking = true;
                    window.requestAnimationFrame(function () {
                        ticking = false;
                        if (track.clientWidth) {
                            galleryCounter.textContent = String(Math.round(track.scrollLeft / track.clientWidth) + 1);
                        }
                    });
                }, { passive: true });
            }

            var navLinks = Array.prototype.slice.call(document.querySelectorAll('[data-nav-link]'));

            if (navLinks.length && 'IntersectionObserver' in window) {
                var byId = {};
                navLinks.forEach(function (link) {
                    byId[link.getAttribute('data-nav-link')] = link;
                });

                var navObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (! entry.isIntersecting) {
                            return;
                        }
                        navLinks.forEach(function (link) {
                            link.classList.remove('is-active');
                        });
                        var active = byId[entry.target.id];
                        if (active) {
                            active.classList.add('is-active');
                        }
                    });
                }, { rootMargin: '-30% 0px -60% 0px' });

                navLinks.forEach(function (link) {
                    if (link.getAttribute('data-nav-link') === 'enquire') {
                        return;
                    }
                    var section = document.getElementById(link.getAttribute('data-nav-link'));
                    if (section) {
                        navObserver.observe(section);
                    }
                });
            }

            var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-dropdown]'));

            function closeDropdowns(except) {
                dropdowns.forEach(function (dropdown) {
                    if (dropdown === except) {
                        return;
                    }
                    dropdown.querySelector('[data-dropdown-menu]').classList.add('hidden');
                    dropdown.querySelector('[data-dropdown-toggle]').setAttribute('aria-expanded', 'false');
                });
            }

            dropdowns.forEach(function (dropdown) {
                var toggle = dropdown.querySelector('[data-dropdown-toggle]');
                var menu = dropdown.querySelector('[data-dropdown-menu]');

                toggle.addEventListener('click', function () {
                    var opening = menu.classList.contains('hidden');
                    closeDropdowns(dropdown);
                    menu.classList.toggle('hidden', ! opening);
                    toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
                });
            });

            document.addEventListener('click', function (event) {
                if (! event.target.closest('[data-dropdown]')) {
                    closeDropdowns(null);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeDropdowns(null);
                }
            });

            var tabWrap = document.querySelector('[data-unit-tabs]');

            if (tabWrap) {
                var unitTabs = Array.prototype.slice.call(tabWrap.querySelectorAll('[data-unit-tab]'));
                var unitPanels = Array.prototype.slice.call(tabWrap.querySelectorAll('[data-unit-panel]'));

                if (unitTabs.length > 1) {
                    var activateUnit = function (index) {
                        unitTabs.forEach(function (tab, i) {
                            tab.classList.toggle('is-active', i === index);
                            tab.setAttribute('aria-selected', i === index ? 'true' : 'false');
                        });
                        unitPanels.forEach(function (panel, i) {
                            panel.hidden = i !== index;
                        });
                    };

                    unitTabs.forEach(function (tab, i) {
                        tab.addEventListener('click', function () {
                            activateUnit(i);
                        });
                    });

                    activateUnit(0);
                }
            }

            // Mobile bottom bar: hidden while the hero is on screen,
            // shown once the visitor has scrolled past it, and hidden
            // again while the enquiry band is in view — it must never
            // float over the form the visitor is filling in. The bar
            // itself only renders on small screens (see the CSS), so
            // these observers are a no-op on desktop.
            var mobileBar = document.querySelector('[data-mobile-bar]');
            var hero = document.querySelector('[data-project-hero]');
            var enquiryBand = document.getElementById('enquire');

            if (mobileBar && 'IntersectionObserver' in window) {
                var heroPast = hero === null;
                var enquiryInView = false;

                var updateBar = function () {
                    mobileBar.classList.toggle('is-visible', heroPast && ! enquiryInView);
                };

                if (hero) {
                    new IntersectionObserver(function (entries) {
                        heroPast = ! entries[0].isIntersecting;
                        updateBar();
                    }, { threshold: 0.05 }).observe(hero);
                }

                if (enquiryBand) {
                    new IntersectionObserver(function (entries) {
                        enquiryInView = entries[0].isIntersecting;
                        updateBar();
                    }, { threshold: 0.05 }).observe(enquiryBand);
                }
            }
        })();
    </script>
@endsection

