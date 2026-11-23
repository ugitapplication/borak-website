@extends('layouts.site')

@section('content')
    @php
        $resolver = app(\App\Support\Media\MediaUrlResolver::class);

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
    @endphp

    <div class="container container--wide page--project">
        <nav aria-label="Breadcrumb" class="mb-8 text-sm text-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ url('/') }}" class="transition-colors hover:text-accent">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects.index') }}" class="transition-colors hover:text-accent">Projects</a></li>
                @if ($project->category)
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ route('projects.index', ['category' => $project->category->slug]) }}" class="transition-colors hover:text-accent">
                            {{ $project->category->name }}
                        </a>
                    </li>
                @endif
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink">{{ $project->name }}</li>
            </ol>
        </nav>

        <header class="page__header">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                @if ($project->category)
                    <span class="border border-line px-2 py-0.5">{{ $project->category->name }}</span>
                @endif
                <span>{{ $project->project_status->label() }}</span>
                @if ($project->code)
                    <span>Ref. {{ $project->code }}</span>
                @endif
            </p>

            <h1 class="mt-4">{{ $project->name }}</h1>

            @if ($locationLines !== [])
                <p class="page__excerpt">{{ implode(' · ', $locationLines) }}</p>
            @endif

            <p class="mt-6 flex flex-wrap items-center gap-3">
                <a
                    href="#enquire"
                    class="inline-flex items-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    Enquire
                </a>
                <a
                    href="#enquire"
                    class="inline-flex items-center gap-2 border border-line px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    Book a site visit
                </a>
                <span class="text-sm text-muted">Enquire for price — pricing is confirmed by the sales team.</span>
            </p>
        </header>

        @if ($cover)
            <figure class="mb-12 overflow-hidden border border-line bg-surface-subtle">
                <x-ui.image
                    :media="$cover"
                    :alt="$cover->displayAlt() ?? $project->name"
                    loading="eager"
                    fetchpriority="high"
                    sizes="100vw"
                    class="h-auto w-full object-cover"
                />
            </figure>
        @endif

        @if ($atAGlance !== [])
            <section aria-labelledby="project-glance-heading" class="mb-12">
                <h2 id="project-glance-heading" class="text-lg font-semibold">At A Glance</h2>

                <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-line pt-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($atAGlance as $row)
                        <div>
                            <dt class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">{{ $row['label'] }}</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $row['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @php
            $moreFacts = collect($facts)->except([
                'Category', 'Status', 'Land area', 'Floors', 'Floor label',
                'Basement floors', 'Total units', 'RAJUK approval',
            ])->all();
        @endphp

        @if ($moreFacts !== [])
            <section aria-labelledby="project-details-heading" class="mb-12">
                <h2 id="project-details-heading" class="text-lg font-semibold">More details</h2>

                <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-line pt-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($moreFacts as $label => $value)
                        <div>
                            <dt class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">{{ $label }}</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($report !== null)
            <section aria-labelledby="project-progress-heading" class="mb-12">
                <h2 id="project-progress-heading" class="text-lg font-semibold">Construction progress</h2>

                <div class="mt-6">
                    <x-project.progress-summary :report="$report" />
                </div>

                @if ($report->workItems->isNotEmpty())
                    <table class="mt-6 w-full border-t border-line text-sm">
                        <caption class="sr-only">Construction progress by work item</caption>
                        <thead>
                            <tr class="border-b border-line text-left text-xs tracking-[0.12em] text-muted uppercase">
                                <th scope="col" class="py-3 pr-4 font-semibold">Work item</th>
                                <th scope="col" class="py-3 pr-4 font-semibold">Status</th>
                                <th scope="col" class="py-3 text-right font-semibold">Complete</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($report->workItems as $item)
                                <tr>
                                    <td class="py-3 pr-4 text-ink">{{ $item['name'] }}</td>
                                    <td class="py-3 pr-4 text-muted">{{ $item['status'] }}</td>
                                    <td class="py-3 text-right font-semibold text-ink tabular-nums">{{ $item['percentage'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <a
                    href="{{ route('projects.construction-progress', ['slug' => $project->slug]) }}"
                    class="mt-6 inline-flex items-center gap-2 border border-accent px-5 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-accent hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    View construction progress
                </a>
            </section>
        @endif

        @if ($locationLines !== [])
            <section aria-labelledby="project-location-heading" class="mb-12">
                <h2 id="project-location-heading" class="text-lg font-semibold">Location</h2>

                <address class="mt-4 not-italic text-sm leading-relaxed text-ink">
                    @foreach ($locationLines as $line)
                        <span class="block">{{ $line }}</span>
                    @endforeach
                </address>

                @if ($project->hasCoordinates())
                    {{-- Server-rendered map embed. No JavaScript map library
                         is required, so the page never shows a JS-only
                         "Loading maps…" state. --}}
                    <div class="mt-6 overflow-hidden border border-line bg-surface-subtle">
                        <iframe
                            title="Map of {{ $project->name }}"
                            src="https://www.google.com/maps?q={{ $project->latitude }},{{ $project->longitude }}&output=embed"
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
                            href="https://www.google.com/maps?q={{ $project->latitude }},{{ $project->longitude }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium text-accent transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            Open in Google Maps
                        </a>
                    </p>
                @endif
            </section>
        @endif

        @if (filled($project->detailed_description))
            <section aria-labelledby="project-description-heading" class="mb-12">
                <h2 id="project-description-heading" class="mb-6 text-lg font-semibold">About {{ $project->name }}</h2>

                <div class="page__content">
                    {!! $project->renderedDescription() !!}
                </div>
            </section>
        @endif

        @if ($specifications !== [])
            <section aria-labelledby="project-specifications-heading" class="mb-12">
                <h2 id="project-specifications-heading" class="mb-6 text-lg font-semibold">Specifications</h2>

                <div class="grid gap-8 sm:grid-cols-2">
                    @foreach ($specifications as $group)
                        <div>
                            <h3 class="text-sm font-semibold tracking-[0.12em] text-muted uppercase">{{ $group['group'] }}</h3>

                            <dl class="mt-4 divide-y divide-line border-y border-line">
                                @foreach ($group['items'] as $item)
                                    <div class="flex flex-wrap items-baseline justify-between gap-3 py-2">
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
            <section aria-labelledby="project-amenities-heading" class="mb-12">
                <h2 id="project-amenities-heading" class="mb-6 text-lg font-semibold">Amenities</h2>

                <ul class="grid gap-4 border-t border-line pt-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($amenities as $amenity)
                        @php($icon = \App\Support\Amenities\AmenityIcon::fromStored($amenity->icon))
                        @php($customIcon = $amenity->customIconMedia)
                        <li class="flex items-start gap-3">
                            @if ($customIcon && $customIcon->isPublic() && $customIcon->isImage())
                                <img
                                    src="{{ $resolver->url($customIcon, 'thumb') }}"
                                    alt=""
                                    class="mt-0.5 h-5 w-5 shrink-0 rounded object-cover"
                                    aria-hidden="true"
                                >
                            @elseif ($icon)
                                <svg
                                    class="mt-0.5 h-5 w-5 shrink-0 text-accent"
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
                                <p class="text-sm font-medium text-ink">{{ $amenity->name }}</p>
                                @if (filled($amenity->description))
                                    <p class="mt-1 text-xs text-muted">{{ $amenity->description }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($gallery->isNotEmpty())
            <section aria-labelledby="project-gallery-heading" class="mb-12">
                <h2 id="project-gallery-heading" class="mb-6 text-lg font-semibold">Gallery</h2>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($gallery as $image)
                        <figure class="overflow-hidden border border-line bg-surface-subtle">
                            <a
                                href="{{ $resolver->url($image) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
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
            <section aria-labelledby="project-floor-plans-heading" class="mb-12">
                <h2 id="project-floor-plans-heading" class="mb-6 text-lg font-semibold">Floor plans</h2>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($floorPlans as $plan)
                        <figure class="overflow-hidden border border-line bg-surface-subtle">
                            <a
                                href="{{ $resolver->url($plan) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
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

        @if ($brochures->isNotEmpty() || $documents->isNotEmpty())
            <section aria-labelledby="project-documents-heading" class="mb-12">
                <h2 id="project-documents-heading" class="mb-6 text-lg font-semibold">Downloads</h2>

                <div class="grid gap-8 sm:grid-cols-2">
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
                                                class="text-sm font-medium text-ink transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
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

        @include('enquiries.form', ['enquiryProject' => $project, 'sourcePage' => $project->publicUrl()])

        @if ($relatedProjects->isNotEmpty())
            <section aria-labelledby="related-projects-heading" class="mb-4 border-t border-line pt-12">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <h2 id="related-projects-heading" class="text-lg font-semibold">Related projects</h2>
                    <a
                        href="{{ $project->category ? route('projects.index', ['category' => $project->category->slug]) : route('projects.index') }}"
                        class="text-sm font-medium text-accent transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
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
@endsection
