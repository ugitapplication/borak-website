@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $contact = $settings->contact();
        $phoneHref = filled($contact['phone'] ?? null) ? preg_replace('/[^0-9+]/', '', $contact['phone']) : null;
        $addressLine = collect([$project->address, $project->area, $project->city, $project->postal_code])->filter()->join(', ');
        $completedCount = $report->workItems->where('percentage', 100)->count();
        $inProgressCount = $report->workItems->filter(fn (array $item): bool => $item['percentage'] > 0 && $item['percentage'] < 100)->count();
        $statusDot = [
            'Completed' => 'bg-emerald-600',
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
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />

                <p class="u-eyebrow u-eyebrow--on-dark mt-10">Construction progress</p>

                <h1 class="mt-4 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $project->name }}</h1>

                @if ($addressLine)
                    <p class="mt-5 flex max-w-xl items-start gap-2 text-lg leading-8 text-on-dark-muted">
                        <svg class="mt-1.5 h-5 w-5 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ $addressLine }}</span>
                    </p>
                @endif

                <div class="mt-10 border-t border-white/15 pt-7">
                    <h2 class="text-[11px] font-semibold tracking-[0.16em] text-on-dark-muted uppercase">Overall progress</h2>
                    <p class="mt-2 font-serif text-6xl leading-none font-normal">{{ $report->overallPercentage }}%</p>
                    <div class="mt-5 h-2 w-full overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Overall construction progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $report->overallPercentage }}">
                        <div class="progress-fill h-full bg-brand-300" style="width: {{ $report->overallPercentage }}%"></div>
                    </div>
                    @if ($report->lastUpdatedAt)
                        <p class="mt-3 text-sm text-on-dark-muted">Last updated {{ $report->lastUpdatedAt->format('F j, Y') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="site-container py-12 lg:py-16">
        <div class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-12">
            <div class="min-w-0">
                @if ($report->workItems->isNotEmpty())
                    <dl class="grid grid-cols-3 gap-px border border-line bg-line" data-reveal>
                        <div class="bg-surface-subtle px-4 py-5 text-center sm:px-6">
                            <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">Work items</dt>
                            <dd class="mt-2 font-serif text-3xl leading-none font-normal text-ink">{{ $report->workItems->count() }}</dd>
                        </div>
                        <div class="bg-surface-subtle px-4 py-5 text-center sm:px-6">
                            <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">Completed</dt>
                            <dd class="mt-2 font-serif text-3xl leading-none font-normal text-ink">{{ $completedCount }}</dd>
                        </div>
                        <div class="bg-surface-subtle px-4 py-5 text-center sm:px-6">
                            <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">In progress</dt>
                            <dd class="mt-2 font-serif text-3xl leading-none font-normal text-ink">{{ $inProgressCount }}</dd>
                        </div>
                    </dl>

                    <section aria-labelledby="construction-progress-items-heading" class="mt-14">
                        <h2 id="construction-progress-items-heading" data-reveal="blur" class="font-serif text-3xl font-normal">Breakdown by work item</h2>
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

                                    <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Progress for {{ $item['name'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percentage'] }}">
                                        <div class="progress-fill h-full {{ $item['status'] === 'Completed' ? 'bg-emerald-600' : 'bg-brand-500' }}" style="width: {{ $item['percentage'] }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                <p class="mt-12" data-reveal>
                    <a
                        href="{{ $project->publicUrl() }}"
                        class="inline-flex min-h-11 items-center gap-2 border border-line px-4 text-sm font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                        Back to {{ $project->name }}
                    </a>
                </p>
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
    </div>

    <x-site.quick-contact
        :phone-href="$phoneHref"
        :whatsapp-url="$settings->whatsappUrl('Hello BORAK, I am interested in '.$project->name.'.')"
    />
@endsection
