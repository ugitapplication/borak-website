@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $contact = $settings->contact();
        $phoneHref = filled($contact['phone'] ?? null) ? preg_replace('/[^0-9+]/', '', $contact['phone']) : null;
        $addressLine = collect([$project->address, $project->area, $project->city, $project->postal_code])->filter()->join(', ');
        $completedCount = $report->workItems->where('percentage', 100)->count();
        $inProgressCount = $report->workItems->filter(fn (array $item): bool => $item['percentage'] > 0 && $item['percentage'] < 100)->count();
        $completedAt = $project->project_status === \App\Enums\ProjectStatus::Completed
            && $project->actual_completion_at !== null
                ? $project->actual_completion_at
                : null;
        $statusDot = [
            'Completed' => 'bg-success',
            'In Progress' => 'bg-brand-500',
            'Not Started' => 'bg-muted',
        ];
        $crumbs = array_filter([
            ['label' => 'Home', 'url' => url('/')],
            ['label' => 'Projects', 'url' => route('projects.index')],
            $project->category ? ['label' => $project->category->name, 'url' => route('projects.index', ['category' => $project->category->slug])] : null,
            ['label' => $project->name, 'url' => $project->publicUrl()],
            ['label' => 'Construction progress'],
        ]);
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
            <div class="{{ $cover ? 'pt-32 md:pt-40' : 'pt-14 md:pt-20' }} pb-12 md:pb-16" data-reveal>
                <div class="hidden md:block">
                    <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />
                </div>

                <p class="mt-8">
                    <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-on-dark transition-colors hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <span aria-hidden="true">‹</span> All projects
                    </a>
                </p>

                <p class="u-eyebrow u-eyebrow--on-dark mt-10">Construction progress</p>

                <h1 class="projects-era__hero-title mt-5 font-normal text-balance">{{ $project->name }}</h1>

                @if ($addressLine)
                    <p class="mt-5 flex max-w-xl items-start gap-2 text-lg leading-8 text-on-dark-muted">
                        <svg class="mt-1.5 h-5 w-5 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ $addressLine }}</span>
                    </p>
                @endif

                <div class="mt-10 border-t border-white/15 pt-7">
                    <h2 class="text-[11px] font-semibold tracking-[0.16em] text-on-dark-muted uppercase">Overall progress</h2>
                    <p class="project-detail__progress-pct project-detail__progress-pct--on-dark mt-2">{{ $report->overallPercentage }}<small>%</small></p>
                    @if ($completedAt)
                        <p class="project-detail__progress-completed project-detail__progress-completed--on-dark">Completed {{ $completedAt->format('F Y') }}</p>
                    @else
                        <div class="mt-5 h-2 w-full overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Overall construction progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $report->overallPercentage }}">
                            <div class="progress-fill h-full bg-brand-300" style="width: {{ $report->overallPercentage }}%"></div>
                        </div>
                        @if ($report->lastUpdatedAt)
                            <p class="mt-3 text-sm text-on-dark-muted">Last updated {{ $report->lastUpdatedAt->format('F j, Y') }}</p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="site-container py-12 lg:py-16">
        <div class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-12">
            <div class="min-w-0">
                @if ($report->workItems->isNotEmpty())
                    <dl class="grid grid-cols-3 divide-x divide-line border border-line bg-surface" data-reveal>
                        <div class="bg-surface px-2 py-4 text-center sm:px-6 sm:py-5">
                            <dt class="text-[10px] font-semibold tracking-[0.1em] text-muted uppercase sm:text-[11px]">Work items</dt>
                            <dd class="mt-2 font-serif text-2xl leading-none font-normal text-ink sm:text-3xl">{{ $report->workItems->count() }}</dd>
                        </div>
                        <div class="bg-surface px-2 py-4 text-center sm:px-6 sm:py-5">
                            <dt class="text-[10px] font-semibold tracking-[0.1em] text-muted uppercase sm:text-[11px]">Completed</dt>
                            <dd class="mt-2 font-serif text-2xl leading-none font-normal text-ink sm:text-3xl">{{ $completedCount }}</dd>
                        </div>
                        <div class="bg-surface px-2 py-4 text-center sm:px-6 sm:py-5">
                            <dt class="text-[10px] font-semibold tracking-[0.1em] text-muted uppercase sm:text-[11px]">In progress</dt>
                            <dd class="mt-2 font-serif text-2xl leading-none font-normal text-ink sm:text-3xl">{{ $inProgressCount }}</dd>
                        </div>
                    </dl>

                    <section aria-labelledby="construction-progress-items-heading" class="mt-14 border-t border-line pt-10 md:pt-12">
                        <p data-reveal="blur" class="project-detail__eyebrow">Work breakdown</p>
                        <h2 data-reveal="blur" id="construction-progress-items-heading" class="project-detail__title mt-3">Breakdown by work item</h2>
                        <p class="mt-3 max-w-2xl text-[15px] leading-7 text-ink-soft">Every stage of the build, in the order the work happens — updated by the project team as each stage moves.</p>

                        <ol class="relative mt-10 before:absolute before:top-2 before:bottom-2 before:left-[5px] before:w-px before:bg-line">
                            @foreach ($report->workItems as $item)
                                <li class="relative pb-10 pl-9 last:pb-0" data-reveal>
                                    <span class="absolute top-[7px] left-0 size-[11px] rounded-full {{ $statusDot[$item['status']] ?? 'bg-muted' }} ring-4 ring-white" aria-hidden="true"></span>

                                    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                        <h3 class="font-serif text-xl font-normal">{{ $item['name'] }}</h3>
                                        <span class="font-serif text-2xl leading-none font-normal text-ink tabular-nums">{{ $item['percentage'] }}%</span>
                                    </div>

                                    <p class="mt-2">
                                        <span class="inline-flex items-center gap-1.5 border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold tracking-[0.08em] text-ink-soft uppercase">
                                            <span class="size-1.5 rounded-full {{ $statusDot[$item['status']] ?? 'bg-muted' }}" aria-hidden="true"></span>
                                            {{ $item['status'] }}
                                        </span>
                                    </p>

                                    @if (filled($item['remarks'] ?? null))
                                        <p class="mt-3 text-sm leading-6 text-muted">{{ $item['remarks'] }}</p>
                                    @endif

                                    <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Progress for {{ $item['name'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percentage'] }}">
                                        <div class="progress-fill h-full {{ $item['status'] === 'Completed' ? 'bg-success' : 'bg-brand-500' }}" style="width: {{ $item['percentage'] }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                <p class="mt-12 {{ $report->workItems->isNotEmpty() ? 'border-t border-line pt-8' : '' }}" data-reveal>
                    <a href="{{ $project->publicUrl() }}" class="projects-era__btn projects-era__btn--outline">
                        <span class="projects-era__btn-fill" aria-hidden="true"></span>
                        <span class="projects-era__btn-label">
                            <span>Back to {{ $project->name }}</span>
                            <span aria-hidden="true">Back to {{ $project->name }}</span>
                        </span>
                    </a>
                </p>
            </div>

            <aside id="enquire" class="scroll-mt-36">
                <div class="border border-line bg-era-cream p-6 shadow-[0_18px_38px_-24px_rgb(11_21_49/0.3)] lg:sticky lg:top-32">
                    <h2 class="font-serif text-2xl font-normal">Send an enquiry</h2>
                    <p class="mt-2 text-sm leading-6 text-muted">Tell us what you are looking for — the sales team confirms availability and pricing for your unit.</p>

                    <div>
                        @include('enquiries.form', ['enquiryProject' => $project, 'sourcePage' => $project->publicUrl(), 'bare' => true])
                    </div>

                    @if ($phoneHref || $settings->whatsappUrl())
                        <div class="mt-6 flex flex-col gap-2 border-t border-line pt-5">
                            @if ($phoneHref)
                                <a href="tel:{{ $phoneHref }}" class="projects-era__btn projects-era__btn--outline w-full">
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>Call {{ $contact['phone'] }}</span>
                                        <span aria-hidden="true">Call {{ $contact['phone'] }}</span>
                                    </span>
                                </a>
                            @endif
                            @if ($settings->whatsappUrl())
                                <a href="{{ $settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.') }}" target="_blank" rel="noopener noreferrer" class="projects-era__btn projects-era__btn--outline w-full">
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <span class="projects-era__btn-label">
                                        <span>WhatsApp the sales team</span>
                                        <span aria-hidden="true">WhatsApp the sales team</span>
                                    </span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    <x-site.quick-contact
        :phone-href="$phoneHref"
        :whatsapp-url="$settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.')"
    />
@endsection
