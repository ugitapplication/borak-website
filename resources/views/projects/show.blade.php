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

        $navItems = array_filter([
            ['id' => 'overview', 'label' => 'Overview'],
            $unitTypes !== [] ? ['id' => 'unit-types', 'label' => 'Unit types'] : null,
            $paymentPlan !== [] ? ['id' => 'payment-plan', 'label' => 'Payment plan'] : null,
            $specifications !== [] ? ['id' => 'specifications', 'label' => 'Specifications'] : null,
            $amenities->isNotEmpty() ? ['id' => 'amenities', 'label' => 'Amenities'] : null,
            $gallery->isNotEmpty() ? ['id' => 'gallery', 'label' => 'Gallery'] : null,
            $floorPlans->isNotEmpty() ? ['id' => 'floor-plans', 'label' => 'Floor plans'] : null,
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
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ implode(' · ', $locationLines) }}</p>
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

    <nav aria-label="On this page" class="sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="site-container flex gap-1 overflow-x-auto py-2">
            @foreach ($navItems as $item)
                <a
                    href="#{{ $item['id'] }}"
                    class="inline-flex min-h-10 shrink-0 items-center px-3 text-sm font-medium whitespace-nowrap text-ink-soft transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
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
                    <section id="overview" aria-labelledby="project-overview-heading" class="scroll-mt-36">
                        <h2 id="project-overview-heading" class="font-serif text-3xl font-normal">Project overview</h2>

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

                @if (filled($project->video_url))
                    <p class="{{ $hasOverview ? 'mt-8' : '' }}">
                        <a
                            href="{{ $project->video_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2.5 border border-line px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <span class="inline-block h-0 w-0 border-y-[5px] border-l-[8px] border-y-transparent border-l-current" aria-hidden="true"></span>
                            Watch the project film
                        </a>
                    </p>
                @endif

                @if ($atAGlance !== [])
                    <section @unless ($hasOverview) id="overview" @endunless aria-labelledby="project-glance-heading" class="{{ $hasOverview || filled($project->video_url) ? 'mt-14' : '' }} scroll-mt-36">
                        <h2 id="project-glance-heading" class="font-serif text-3xl font-normal">At A Glance</h2>

                        <dl class="mt-7 grid gap-x-8 gap-y-5 border-t border-line pt-7 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($atAGlance as $row)
                                <div>
                                    <dt class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">{{ $row['label'] }}</dt>
                                    <dd class="mt-1.5 text-[15px] text-ink">{{ $row['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($moreFacts !== [])
                    <section aria-labelledby="project-details-heading" class="mt-14">
                        <h2 id="project-details-heading" class="font-serif text-3xl font-normal">More details</h2>

                        <dl class="mt-7 grid gap-x-8 gap-y-5 border-t border-line pt-7 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($moreFacts as $label => $value)
                                <div>
                                    <dt class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">{{ $label }}</dt>
                                    <dd class="mt-1.5 text-[15px] text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif


                @if ($unitTypes !== [])
                    <section id="unit-types" aria-labelledby="project-unit-types-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-unit-types-heading" class="font-serif text-3xl font-normal">Unit types</h2>
                        <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Choose the layout that fits your family — every type can be seen in person on a site visit.</p>

                        <div class="mt-8 grid gap-5 sm:grid-cols-2">
                            @foreach ($unitTypes as $type)
                                <article class="project-card group flex flex-col border border-line bg-surface">
                                    @if ($type['planMedia'])
                                        <a
                                            href="{{ $resolver->url($type['planMedia']) }}"
                                            data-lightbox
                                            data-caption="{{ $type['name'] }} — floor plan"
                                            class="block aspect-[4/3] overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
                                            aria-label="View the {{ $type['name'] }} floor plan"
                                        >
                                            <x-ui.image
                                                :media="$type['planMedia']"
                                                :alt="$type['planMedia']->displayAlt() ?? $type['name'].' floor plan'"
                                                sizes="(max-width: 1024px) 100vw, 40vw"
                                                class="h-full w-full object-contain"
                                            />
                                        </a>
                                    @endif

                                    <div class="flex flex-1 flex-col p-5">
                                        <h3 class="font-serif text-xl font-normal">{{ $type['name'] }}</h3>

                                        <p class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-soft">
                                            @if ($type['bedrooms'] !== null)
                                                <span>{{ $type['bedrooms'] }} {{ Str::plural('Bed', $type['bedrooms']) }}</span>
                                            @endif
                                            @if ($type['bathrooms'] !== null)
                                                <span>{{ $type['bathrooms'] }} {{ Str::plural('Bath', $type['bathrooms']) }}</span>
                                            @endif
                                            @if ($type['size'])
                                                <span>{{ $type['size'] }}</span>
                                            @endif
                                        </p>

                                        @if ($type['note'])
                                            <p class="mt-2.5 text-sm leading-6 text-muted">{{ $type['note'] }}</p>
                                        @endif

                                        <p class="mt-4 pt-1">
                                            <a href="#enquire" class="text-sm font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                                Enquire about this type
                                            </a>
                                        </p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($paymentPlan !== [])
                    <section id="payment-plan" aria-labelledby="project-payment-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-payment-heading" class="font-serif text-3xl font-normal">Payment plan</h2>
                        <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Pay as the building rises. The sales team confirms the exact schedule for your unit before booking.</p>

                        @php($allPercents = collect($paymentPlan)->every(fn ($stage) => $stage['percent'] !== null))

                        @if ($allPercents)
                            <div class="mt-8 flex h-2.5 w-full overflow-hidden rounded-full" role="img" aria-label="Payment split: {{ collect($paymentPlan)->map(fn ($stage) => $stage['percent'].'% '.$stage['label'])->implode(', ') }}">
                                @foreach ($paymentPlan as $stage)
                                    <div class="{{ $loop->even ? 'bg-brand-300' : 'bg-brand-500' }}" style="width: {{ $stage['percent'] }}%"></div>
                                @endforeach
                            </div>
                        @endif

                        <ol class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($paymentPlan as $stage)
                                <li class="border-t-2 border-brand-500 pt-4">
                                    @if ($stage['percent'] !== null)
                                        <p class="font-serif text-4xl font-normal text-brand-500">{{ $stage['percent'] }}%</p>
                                    @endif
                                    <p class="mt-1.5 text-[15px] font-medium text-ink">{{ $stage['label'] }}</p>
                                    @if ($stage['note'])
                                        <p class="mt-1 text-sm leading-6 text-muted">{{ $stage['note'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($specifications !== [])
                    <section id="specifications" aria-labelledby="project-specifications-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-specifications-heading" class="font-serif text-3xl font-normal">Specifications</h2>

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
                    <section id="amenities" aria-labelledby="project-amenities-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-amenities-heading" class="font-serif text-3xl font-normal">Amenities</h2>

                        <ul class="mt-8 grid gap-x-6 gap-y-5 border-t border-line pt-8 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($amenities as $amenity)
                                @php($icon = \App\Support\Amenities\AmenityIcon::fromStored($amenity->icon))
                                @php($customIcon = $amenity->customIconMedia)
                                <li class="flex items-start gap-3">
                                    @if ($customIcon && $customIcon->isPublic() && $customIcon->isImage())
                                        <img
                                            src="{{ $resolver->url($customIcon, 'thumb') }}"
                                            alt=""
                                            class="mt-0.5 h-6 w-6 shrink-0 rounded object-cover"
                                            aria-hidden="true"
                                        >
                                    @elseif ($icon)
                                        <svg
                                            class="mt-0.5 h-6 w-6 shrink-0 text-brand-500"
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
                                    @endif
                                    <div>
                                        <p class="text-[15px] font-medium text-ink">{{ $amenity->name }}</p>
                                        @if (filled($amenity->description))
                                            <p class="mt-1 text-[13px] leading-5 text-muted">{{ $amenity->description }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($gallery->isNotEmpty())
                    <section id="gallery" aria-labelledby="project-gallery-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-gallery-heading" class="font-serif text-3xl font-normal">Gallery</h2>

                        <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($gallery as $image)
                                <figure class="overflow-hidden border border-line bg-surface-subtle">
                                    <a
                                        href="{{ $resolver->url($image) }}"
                                        data-lightbox
                                        data-caption="{{ $image->title }}"
                                        class="block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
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
                                        <figcaption class="px-3 py-2 text-sm text-muted">{{ $image->title }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($floorPlans->isNotEmpty())
                    <section id="floor-plans" aria-labelledby="project-floor-plans-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-floor-plans-heading" class="font-serif text-3xl font-normal">Floor plans</h2>

                        <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($floorPlans as $plan)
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
                                            sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
                                            class="h-full w-full object-contain"
                                        />
                                    </a>

                                    @if (filled($plan->title))
                                        <figcaption class="px-3 py-2 text-sm text-muted">{{ $plan->title }}</figcaption>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($report !== null)
                    <section id="progress" aria-labelledby="project-progress-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-progress-heading" class="font-serif text-3xl font-normal">Construction progress</h2>

                        <div class="mt-7 border border-line bg-surface-subtle p-6">
                            <x-project.progress-summary :report="$report" />
                        </div>

                        <p class="mt-5">
                            <x-ui.button href="{{ route('projects.construction-progress', ['slug' => $project->slug]) }}" variant="outline">View construction progress</x-ui.button>
                        </p>
                    </section>
                @endif

                @if ($locationLines !== [])
                    <section id="location" aria-labelledby="project-location-heading" class="mt-14 scroll-mt-36">
                        <h2 id="project-location-heading" class="font-serif text-3xl font-normal">Location</h2>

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

                @if ($brochures->isNotEmpty() || $documents->isNotEmpty())
                    <section aria-labelledby="project-documents-heading" class="mt-14">
                        <h2 id="project-documents-heading" class="font-serif text-3xl font-normal">Downloads</h2>

                        <div class="mt-8 grid gap-10 sm:grid-cols-2">
                            @foreach (['Brochures' => $brochures, 'Documents' => $documents] as $groupLabel => $group)
                                @if ($group->isNotEmpty())
                                    <div>
                                        <h3 class="text-sm font-semibold tracking-[0.12em] text-muted uppercase">{{ $groupLabel }}</h3>

                                        <ul class="mt-4 divide-y divide-line border-y border-line">
                                            @foreach ($group as $pdf)
                                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                                    <a
                                                        href="{{ $resolver->url($pdf) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="text-sm font-medium text-ink transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                                    >
                                                        {{ $pdf->title ?: $pdf->original_name }}
                                                    </a>

                                                    <span class="text-xs text-muted">PDF · {{ $pdf->formattedSize() }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            @endforeach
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
                </div>
            </aside>
        </div>

        @if ($relatedProjects->isNotEmpty())
            <section aria-labelledby="related-projects-heading" class="mt-16 border-t border-line pt-12">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <h2 id="related-projects-heading" class="font-serif text-3xl font-normal">Related projects</h2>
                    <a
                        href="{{ $project->category ? route('projects.index', ['category' => $project->category->slug]) : route('projects.index') }}"
                        class="text-sm font-medium text-brand-500 transition-colors hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        View all projects
                    </a>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($relatedProjects as $related)
                        @include('projects.partials.card', ['project' => $related])
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <dialog id="project-lightbox" class="m-auto w-[min(1100px,94vw)] max-w-none bg-surface-dark p-0 text-on-dark backdrop:bg-surface-dark/85" aria-label="Image viewer">
        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
            <p class="min-w-0 truncate text-sm text-on-dark-muted"><span data-lightbox-caption></span></p>
            <div class="flex shrink-0 items-center gap-1.5">
                <span class="mr-1 text-xs text-on-dark-muted tabular-nums" data-lightbox-counter></span>
                <button type="button" data-lightbox-prev class="inline-flex h-10 w-10 items-center justify-center border border-white/20 text-on-dark transition-colors hover:border-white/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" aria-label="Previous image">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" data-lightbox-next class="inline-flex h-10 w-10 items-center justify-center border border-white/20 text-on-dark transition-colors hover:border-white/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" aria-label="Next image">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
                <button type="button" data-lightbox-close class="inline-flex h-10 w-10 items-center justify-center border border-white/20 text-on-dark transition-colors hover:border-white/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" aria-label="Close image viewer">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <img data-lightbox-img src="" alt="" class="max-h-[78vh] w-full object-contain">
    </dialog>

    <script>
        (function () {
            var dialog = document.getElementById('project-lightbox');
            if (! dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
            var img = dialog.querySelector('[data-lightbox-img]');
            var caption = dialog.querySelector('[data-lightbox-caption]');
            var counter = dialog.querySelector('[data-lightbox-counter]');
            var current = 0;

            function show(index) {
                current = (index + links.length) % links.length;
                var link = links[current];
                img.src = link.getAttribute('href');
                img.alt = link.getAttribute('aria-label') || '';
                caption.textContent = link.getAttribute('data-caption') || '';
                counter.textContent = (current + 1) + ' / ' + links.length;
            }

            links.forEach(function (link, index) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    show(index);
                    dialog.showModal();
                });
            });

            dialog.querySelector('[data-lightbox-close]').addEventListener('click', function () { dialog.close(); });
            dialog.querySelector('[data-lightbox-prev]').addEventListener('click', function () { show(current - 1); });
            dialog.querySelector('[data-lightbox-next]').addEventListener('click', function () { show(current + 1); });

            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });

            dialog.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowLeft') {
                    show(current - 1);
                }
                if (event.key === 'ArrowRight') {
                    show(current + 1);
                }
            });
        })();
    </script>
@endsection
