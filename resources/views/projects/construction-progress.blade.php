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
    @endphp

    <div class="site-container py-10 lg:py-14">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2 text-sm text-muted">
                <li><a href="{{ url('/') }}" class="transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Home</a></li>
                <li aria-hidden="true" class="text-line">/</li>
                <li><a href="{{ route('projects.index') }}" class="transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Projects</a></li>
                @if ($project->category)
                    <li aria-hidden="true" class="text-line">/</li>
                    <li>
                        <a href="{{ route('projects.index', ['category' => $project->category->slug]) }}" class="transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            {{ $project->category->name }}
                        </a>
                    </li>
                @endif
                <li aria-hidden="true" class="text-line">/</li>
                <li><a href="{{ $project->publicUrl() }}" class="transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $project->name }}</a></li>
                <li aria-hidden="true" class="text-line">/</li>
                <li aria-current="page" class="font-medium text-ink">Construction progress</li>
            </ol>
        </nav>

        <header class="mt-10" data-reveal>
            <p class="u-eyebrow">Construction progress</p>
            <h1 class="mt-3 font-serif text-4xl leading-[1.05] font-normal text-balance md:text-5xl">{{ $project->name }}</h1>
            @if ($addressLine)
                <p class="mt-3 flex items-center gap-1.5 text-[15px] text-ink-soft">
                    <svg class="h-4 w-4 shrink-0 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    {{ $addressLine }}
                </p>
            @endif
        </header>

        @if ($cover)
            <figure class="mt-8" data-reveal>
                <div class="aspect-[16/10] overflow-hidden bg-surface-subtle sm:aspect-[21/9]">
                    <x-ui.image
                        :media="$cover"
                        :alt="$cover->displayAlt() ?? $project->name"
                        sizes="(max-width: 1440px) 100vw, 1440px"
                        class="h-full w-full object-cover"
                    />
                </div>
            </figure>
        @endif

        <div class="mt-10 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-12">
            <div class="min-w-0">
                <section aria-labelledby="construction-progress-overall-heading">
                    <h2 id="construction-progress-overall-heading" data-reveal="blur" class="font-serif text-3xl font-normal">Overall progress</h2>

                    <div class="mt-6 border border-line bg-surface p-6 sm:p-7" data-reveal>
                        <x-project.progress-summary :report="$report" />

                        @if ($report->workItems->isNotEmpty())
                            <dl class="mt-6 grid grid-cols-3 divide-x divide-line border-t border-line pt-5 text-center">
                                <div class="px-2">
                                    <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">Work items</dt>
                                    <dd class="mt-1.5 font-serif text-2xl leading-none font-normal text-ink">{{ $report->workItems->count() }}</dd>
                                </div>
                                <div class="px-2">
                                    <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">Completed</dt>
                                    <dd class="mt-1.5 font-serif text-2xl leading-none font-normal text-ink">{{ $completedCount }}</dd>
                                </div>
                                <div class="px-2">
                                    <dt class="text-[11px] font-semibold tracking-[0.1em] text-muted uppercase">In progress</dt>
                                    <dd class="mt-1.5 font-serif text-2xl leading-none font-normal text-ink">{{ $inProgressCount }}</dd>
                                </div>
                            </dl>
                        @endif
                    </div>
                </section>

                @if ($report->workItems->isNotEmpty())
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
