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
            'Land area' => $project->land_area_value !== null && $project->land_area_unit !== null
                ? trim((string) $project->land_area_value).' '.$project->land_area_unit->label()
                : null,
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

        $locationLines = array_values(array_filter([
            $project->address,
            collect([$project->area, $project->city, $project->postal_code])
                ->filter(fn ($value) => filled($value))
                ->implode(', '),
        ], fn ($value) => filled($value)));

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
            $project->land_area_value !== null && $project->land_area_unit !== null
                ? ['label' => 'Land area', 'value' => trim((string) $project->land_area_value).' '.$project->land_area_unit->label()]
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

        $navItems = array_filter([
            ['id' => 'overview', 'label' => 'Overview'],
            $unitTypes !== [] ? ['id' => 'unit-types', 'label' => 'Unit types'] : null,
            $paymentPlan !== [] ? ['id' => 'payment-plan', 'label' => 'Payment plan'] : null,
            $specifications !== [] ? ['id' => 'specifications', 'label' => 'Specifications'] : null,
            $amenities->isNotEmpty() ? ['id' => 'amenities', 'label' => 'Amenities'] : null,
            $gallery->isNotEmpty() || $standalonePlans->isNotEmpty() ? ['id' => 'gallery', 'label' => 'Gallery'] : null,
            $standalonePlans->isNotEmpty() ? ['id' => 'floor-plans', 'label' => 'Floor plans'] : null,
            $report !== null ? ['id' => 'progress', 'label' => 'Progress'] : null,
            $locationLines !== [] ? ['id' => 'location', 'label' => 'Location'] : null,
            ['id' => 'enquire', 'label' => 'Enquire'],
        ]);

        $moreFacts = collect($facts)->except([
            'Category', 'Status', 'Land area', 'Floors', 'Floor label',
            'Basement floors', 'Total units', 'RAJUK approval',
        ])->all();

        $hasOverview = filled($project->short_description) || filled($project->detailed_description);

        $mapQuery = $project->hasCoordinates()
            ? rtrim(rtrim((string) $project->latitude, '0'), '.').','.rtrim(rtrim((string) $project->longitude, '0'), '.')
            : null;
    @endphp

    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if ($cover)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$cover"
                    :alt="''"
                    loading="eager"
                    fetchpriority="high"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-surface-dark/80 via-surface-dark/30 to-transparent lg:hidden"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="{{ $cover ? 'pt-32 md:pt-40' : 'pt-14 md:pt-20' }} max-w-3xl pb-12 md:pb-16" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />

                <p class="mt-8 flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 bg-surface/90 px-2.5 py-1 text-[11px] font-semibold tracking-[0.08em] text-ink uppercase backdrop-blur">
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

                <h1 class="mt-5 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $project->name }}</h1>

                @if ($locationLines !== [])
                    <p class="mt-5 flex max-w-xl items-start gap-2 text-lg leading-8 text-on-dark-muted">
                        <svg class="mt-1.5 h-5 w-5 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ implode(' · ', $locationLines) }}</span>
                    </p>
                @endif

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-ui.button href="#enquire" variant="light" size="lg">Enquire</x-ui.button>
                    <x-ui.button href="#enquire" variant="outline-light" size="lg">Book a site visit</x-ui.button>
                    <span class="text-sm text-on-dark-muted">Enquire for price — pricing is confirmed by the sales team.</span>
                </div>

                @if ($heroFacts !== [])
                    <dl class="mt-10 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-white/15 pt-6 sm:grid-cols-3 lg:grid-cols-5">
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
    </section>

    @if ($firstBrochure || $firstPlan || $firstPlanDocument || filled($project->video_url))
        <div class="border-b border-line bg-surface">
            <div class="site-container py-4">
                <div class="flex flex-wrap items-center gap-2.5" data-reveal>
                    @if ($brochures->count() > 1)
                        <div class="relative" data-dropdown>
                            <button
                                type="button"
                                data-dropdown-toggle
                                aria-haspopup="true"
                                aria-expanded="false"
                                class="inline-flex min-h-11 items-center gap-2 bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                Download Brochure
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="absolute top-full left-0 z-40 mt-2 hidden w-72 max-w-[80vw] border border-line bg-surface py-1.5 shadow-[0_18px_38px_-18px_rgb(11_21_49/0.35)]" data-dropdown-menu role="menu">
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
                            class="inline-flex min-h-11 items-center gap-2 bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                            Download Brochure
                        </a>
                    @endif
                    @if ($floorPlanDocuments->count() > 1)
                        <div class="relative" data-dropdown>
                            <button
                                type="button"
                                data-dropdown-toggle
                                aria-haspopup="true"
                                aria-expanded="false"
                                class="inline-flex min-h-11 items-center gap-2 border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="1"/><path d="M3 9h18M9 21V9"/></svg>
                                Floor Plans
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="absolute top-full left-0 z-40 mt-2 hidden w-72 max-w-[80vw] border border-line bg-surface py-1.5 shadow-[0_18px_38px_-18px_rgb(11_21_49/0.35)]" data-dropdown-menu role="menu">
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
                            class="inline-flex min-h-11 items-center gap-2 border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="1"/><path d="M3 9h18M9 21V9"/></svg>
                            Floor Plans
                        </a>
                    @endif
                    @if (filled($project->video_url))
                        <a
                            href="{{ $project->video_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <span class="inline-block h-0 w-0 border-y-[5px] border-l-[8px] border-y-transparent border-l-current" aria-hidden="true"></span>
                            Watch the project film
                        </a>
                    @endif
                </div>

            </div>
        </div>
    @endif

    <nav aria-label="On this page" class="sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="site-container no-scrollbar flex gap-1 overflow-x-auto py-2">
            @foreach ($navItems as $item)
                <a
                    href="#{{ $item['id'] }}"
                    data-nav-link="{{ $item['id'] }}"
                    class="project-nav-link inline-flex min-h-10 shrink-0 items-center px-3 text-sm font-medium whitespace-nowrap text-ink-soft transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    <div class="site-container py-12 md:py-16">
        <div class="grid gap-14 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-12">
            <div class="min-w-0">
                @if ($hasOverview)
                    <section id="overview" aria-labelledby="project-overview-heading" class="scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-overview-heading" class="font-serif text-3xl font-normal">Project overview</h2>

                        @if (filled($project->short_description))
                            <p class="mt-5 max-w-3xl text-lg leading-8 text-ink-soft">{{ $project->short_description }}</p>
                        @endif

                        @if (filled($project->detailed_description))
                            <div class="page__content mt-6 max-w-3xl">
                                {!! $project->renderedDescription() !!}
                            </div>
                        @endif
                    </section>
                @endif

                @if ($atAGlance !== [])
                    <section @unless ($hasOverview) id="overview" @endunless aria-labelledby="project-glance-heading" class="{{ $hasOverview ? 'mt-14' : '' }} scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-glance-heading" class="font-serif text-3xl font-normal">At A Glance</h2>

                        <dl class="mt-7 grid grid-cols-2 border-t border-l border-line lg:grid-cols-3">
                            @foreach ($atAGlance as $row)
                                <div class="border-r border-b border-line bg-surface-subtle p-4 sm:p-5">
                                    <dt class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">{{ $row['label'] }}</dt>
                                    <dd class="mt-1.5 font-serif text-lg text-ink">{{ $row['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($moreFacts !== [])
                    <section aria-labelledby="project-details-heading" class="mt-14" data-reveal>
                        <h2 data-reveal="blur" id="project-details-heading" class="font-serif text-3xl font-normal">More details</h2>

                        <dl class="mt-7 grid grid-cols-2 border-t border-l border-line lg:grid-cols-3">
                            @foreach ($moreFacts as $label => $value)
                                <div class="border-r border-b border-line bg-surface-subtle p-4 sm:p-5">
                                    <dt class="text-[11px] font-semibold tracking-[0.12em] text-muted uppercase">{{ $label }}</dt>
                                    <dd class="mt-1.5 text-[15px] text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif


                @if ($unitTypes !== [])
                    <section id="unit-types" aria-labelledby="project-unit-types-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-unit-types-heading" class="font-serif text-3xl font-normal">Unit types</h2>
                        <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Choose the layout that fits your family — every type can be seen in person on a site visit.</p>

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
                                                    class="block aspect-[4/3] overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent lg:aspect-auto lg:min-h-[340px]"
                                                    aria-label="View the {{ $type['name'] }} floor plan"
                                                >
                                                    <x-ui.image
                                                        :media="$type['planMedia']"
                                                        :alt="$type['planMedia']->displayAlt() ?? $type['name'].' floor plan'"
                                                        sizes="(max-width: 1024px) 100vw, 40vw"
                                                        class="h-full w-full object-contain"
                                                    />
                                                </a>
                                            @else
                                                <div class="flex aspect-[4/3] flex-col items-center justify-center gap-2.5 bg-surface-subtle px-6 text-center lg:aspect-auto lg:min-h-[340px]">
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
                    </section>
                @endif

                @if ($paymentPlan !== [])
                    <section id="payment-plan" aria-labelledby="project-payment-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <div class="bg-surface-dark p-6 text-on-dark sm:p-8">
                            <h2 data-reveal="blur" id="project-payment-heading" class="font-serif text-3xl font-normal">Payment plan</h2>
                            <p class="mt-3 max-w-2xl text-[15px] leading-7 text-on-dark-muted">Pay as the building rises. The sales team confirms the exact schedule for your unit before booking.</p>

                            @php($allPercents = collect($paymentPlan)->every(fn ($stage) => $stage['percent'] !== null))

                            @if ($allPercents)
                                <div class="mt-8 flex h-2.5 w-full overflow-hidden rounded-full" role="img" aria-label="Payment split: {{ collect($paymentPlan)->map(fn ($stage) => $stage['percent'].'% '.$stage['label'])->implode(', ') }}">
                                    @foreach ($paymentPlan as $stage)
                                        <div class="{{ $loop->even ? 'bg-white/70' : 'bg-brand-300' }}" style="width: {{ $stage['percent'] }}%"></div>
                                    @endforeach
                                </div>
                            @endif

                            <ol class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($paymentPlan as $stage)
                                    <li class="border-t-2 border-brand-300 pt-4">
                                        @if ($stage['percent'] !== null)
                                            <p class="font-serif text-4xl font-normal text-brand-300">{{ $stage['percent'] }}%</p>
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

                @if ($specifications !== [])
                    <section id="specifications" aria-labelledby="project-specifications-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-specifications-heading" class="font-serif text-3xl font-normal">Specifications</h2>

                        <div class="mt-8 grid gap-10 sm:grid-cols-2">
                            @foreach ($specifications as $group)
                                <div>
                                    @if ($group['group'] !== '')
                                        <h3 class="text-sm font-semibold tracking-[0.12em] text-muted uppercase">{{ $group['group'] }}</h3>
                                    @endif

                                    <dl class="divide-y divide-line border-y border-line {{ $group['group'] !== '' ? 'mt-4' : '' }}">
                                        @foreach ($group['items'] as $item)
                                            <div class="flex flex-wrap items-baseline justify-between gap-3 py-2.5">
                                                <dt class="text-sm text-muted">{{ $item['label'] }}</dt>
                                                <dd class="text-sm text-ink">{{ $item['value'] }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($amenities->isNotEmpty())
                    <section id="amenities" aria-labelledby="project-amenities-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-amenities-heading" class="font-serif text-3xl font-normal">Amenities</h2>

                        <ul class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                            @foreach ($amenities as $amenity)
                                @php($icon = \App\Support\Amenities\AmenityIcon::fromStored($amenity->icon))
                                @php($customIcon = $amenity->customIconMedia)
                                <li class="border border-line bg-surface p-4 sm:p-5" data-reveal style="transition-delay: {{ min($loop->index, 5) * 60 }}ms">
                                    @if ($customIcon && $customIcon->isPublic() && $customIcon->isImage())
                                        <span class="flex h-11 w-11 items-center justify-center bg-brand-500/10">
                                            <img
                                                src="{{ $resolver->url($customIcon, 'thumb') }}"
                                                alt=""
                                                class="h-6 w-6 rounded object-cover"
                                                aria-hidden="true"
                                            >
                                        </span>
                                    @elseif ($icon)
                                        <span class="flex h-11 w-11 items-center justify-center bg-brand-500/10 text-brand-500">
                                            <svg
                                                class="h-6 w-6"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                                focusable="false"
                                            >
                                                {!! $icon->svgBody() !!}
                                            </svg>
                                        </span>
                                    @endif
                                    <p class="mt-3 text-[15px] font-medium text-ink">{{ $amenity->name }}</p>
                                    @if (filled($amenity->description))
                                        <p class="mt-1 text-[13px] leading-5 text-muted">{{ $amenity->description }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($gallery->isNotEmpty() || $standalonePlans->isNotEmpty())
                    <section id="gallery" aria-labelledby="project-gallery-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <div class="flex items-end justify-between gap-4">
                            <h2 data-reveal="blur" id="project-gallery-heading" class="font-serif text-3xl font-normal">Gallery</h2>

                            @if ($gallery->count() > 1)
                                <p class="text-sm text-muted tabular-nums sm:hidden"><span data-gallery-counter>1</span> / {{ $gallery->count() }}</p>
                            @endif
                        </div>

                        @if ($gallery->isNotEmpty())
                            <div
                                data-gallery-track
                                class="no-scrollbar -mx-6 mt-7 flex snap-x snap-mandatory overflow-x-auto px-6 sm:mx-0 sm:grid sm:auto-rows-[190px] sm:snap-none sm:grid-cols-4 sm:gap-3 sm:overflow-visible sm:px-0 xl:auto-rows-[220px]"
                            >
                                @foreach ($gallery as $image)
                                    <figure class="relative w-full shrink-0 snap-center overflow-hidden bg-surface-subtle sm:w-auto {{ $loop->first ? 'sm:col-span-2 sm:row-span-2' : '' }} {{ $loop->index >= 5 ? 'sm:hidden' : '' }}">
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
                                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-surface-dark/70 to-transparent px-3 pt-8 pb-2.5 text-sm text-white">{{ $image->title }}</figcaption>
                                        @endif
                                    </figure>
                                @endforeach
                            </div>

                            @if ($gallery->count() > 5)
                                <p class="mt-4 hidden text-right sm:block">
                                    <button
                                        type="button"
                                        data-lightbox-index="0"
                                        class="text-sm font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                        View all {{ $gallery->count() }} photos
                                    </button>
                                </p>
                            @endif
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
                    </section>
                @endif

                @if ($report !== null)
                    <section id="progress" aria-labelledby="project-progress-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-progress-heading" class="font-serif text-3xl font-normal">Construction progress</h2>

                        <div class="mt-7 border border-line bg-surface p-6 sm:p-7">
                            <x-project.progress-summary :report="$report" />
                        </div>

                        <p class="mt-5">
                            <x-ui.button href="{{ route('projects.construction-progress', ['slug' => $project->slug]) }}" variant="outline">View construction progress</x-ui.button>
                        </p>
                    </section>
                @endif

                @if ($locationLines !== [])
                    <section id="location" aria-labelledby="project-location-heading" class="mt-14 scroll-mt-36" data-reveal>
                        <h2 data-reveal="blur" id="project-location-heading" class="font-serif text-3xl font-normal">Location</h2>

                        <div class="mt-7 grid gap-8 lg:grid-cols-[minmax(0,1fr)_280px]">
                            <div>
                                <address class="not-italic text-[15px] leading-7 text-ink">
                                    @foreach ($locationLines as $line)
                                        <span class="block">{{ $line }}</span>
                                    @endforeach
                                </address>

                                @if ($project->hasCoordinates())
                                    <div class="mt-5 overflow-hidden border border-line bg-surface-subtle">
                                        <iframe
                                            title="Map of {{ $project->name }}"
                                            src="https://www.google.com/maps?q={{ $mapQuery }}&output=embed"
                                            width="800"
                                            height="450"
                                            style="border: 0; width: 100%;"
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

            </div>

            <aside id="enquire" class="scroll-mt-36">
                <div class="border border-line bg-surface p-6 shadow-[0_18px_38px_-24px_rgb(11_21_49/0.3)] lg:sticky lg:top-32">
                    <h2 class="font-serif text-2xl font-normal">Send an enquiry</h2>
                    <p class="mt-2 text-sm leading-6 text-muted">Enquire about {{ $project->name }} — Enquire for price, pricing is confirmed by the sales team. We reply within one working day.</p>

                    <div>
                        @include('enquiries.form', ['enquiryProject' => $project, 'sourcePage' => $project->publicUrl(), 'bare' => true])
                    </div>

                    @if ($phoneHref || $settings->whatsappUrl())
                        <div class="mt-6 flex flex-col gap-2 border-t border-line pt-5">
                            @if ($phoneHref)
                                <a href="tel:{{ $phoneHref }}" class="inline-flex min-h-11 items-center justify-center border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                    Call {{ $contact['phone'] }}
                                </a>
                            @endif
                            @if ($settings->whatsappUrl())
                                <a href="{{ $settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                    WhatsApp the sales team
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($documents->isNotEmpty())
                        <div class="mt-6 border-t border-line pt-5">
                            <h3 class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">Documents</h3>
                            <ul class="mt-3 space-y-2">
                                @foreach ($documents as $pdf)
                                    <li>
                                        <a
                                            href="{{ $resolver->url($pdf) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm font-medium text-ink transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                            {{ $pdf->title ?: $pdf->original_name }}
                                        </a>
                                        <span class="text-xs text-muted">· PDF · {{ $pdf->formattedSize() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        @if ($relatedProjects->isNotEmpty())
            <section aria-labelledby="related-projects-heading" class="mt-16 border-t border-line pt-12">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <h2 data-reveal="blur" id="related-projects-heading" class="font-serif text-3xl font-normal">Related projects</h2>
                    <a
                        href="{{ $project->category ? route('projects.index', ['category' => $project->category->slug]) : route('projects.index') }}"
                        class="text-sm font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        View all projects
                    </a>
                </div>

                <div class="no-scrollbar -mx-6 flex snap-x snap-mandatory gap-4 overflow-x-auto px-6 pb-1 sm:mx-0 sm:grid sm:snap-none sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3">
                    @foreach ($relatedProjects as $related)
                        <div class="w-[80%] max-w-80 shrink-0 snap-start sm:w-auto sm:max-w-none">
                            @include('projects.partials.card', ['project' => $related])
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-site.quick-contact
        :phone-href="$phoneHref"
        :whatsapp-url="$settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.')"
    />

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
        })();
    </script>
@endsection
