@extends('layouts.site')

@section('content')
    {{-- A photographic hero like the projects listing: a published
         project's cover under the dark gradient (deep navy when no
         cover exists), breadcrumbs, and the page intro. --}}
    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if (($heroImage ?? null) !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl {{ ($heroImage ?? null) !== null ? 'pt-32 pb-14 md:pt-40 md:pb-20' : 'py-14 md:py-20' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => 'About Us', 'url' => url('/about-us')],
                    ['label' => 'Board of Directors'],
                ]" />

                <p class="kicker kicker--on-dark mt-7">Company</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">Board of Directors</h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">
                    Board and executive records published by the company.
                </p>
            </div>
        </div>
    </section>

    @if ($board->isEmpty() && $executiveGroups->isEmpty())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="Leadership profiles are not published yet"
                    text="Verified leadership records will appear here once they are published in the admin panel."
                />
            </div>
        </section>
    @else
        @php
            $showGovernance = $board->isNotEmpty() || $committees->isNotEmpty();
        @endphp

        <nav aria-label="On this page" class="leadership-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
            <div class="site-container">
                <ul class="leadership-nav__list">
                    <li><a class="leadership-nav__link" href="#board-of-directors">Board</a></li>
                    @if ($executiveGroups->isNotEmpty())
                        <li><a class="leadership-nav__link" href="#executive-leadership">Executives</a></li>
                    @endif
                    @if ($showGovernance)
                        <li><a class="leadership-nav__link" href="#governance">Governance</a></li>
                    @endif
                </ul>
            </div>
        </nav>

        <section class="section" id="board-of-directors" aria-labelledby="board-heading">
            <div class="site-container" data-reveal>
                <div class="company-section__header">
                    <div>
                        <p class="kicker">{{ $boardGroup?->name ?? 'Board of Directors' }}</p>
                        <h2 class="company-section__title" id="board-heading">{{ $boardGroup?->name ?? 'Board of Directors' }}</h2>

                        @if (filled($boardGroup?->description))
                            <p class="company-section__intro">{{ $boardGroup->description }}</p>
                        @endif
                    </div>
                </div>

                @if ($board->isEmpty())
                    <p class="text-muted">Board profiles are not published yet.</p>
                @else
                    <div class="leadership-grid">
                        @foreach ($board as $person)
                            @include('company.partials.person-card', ['person' => $person])
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($executiveGroups->isNotEmpty())
            <section class="section section--subtle" id="executive-leadership" aria-labelledby="executives-heading">
                <div class="site-container" data-reveal>
                    <div class="company-section__header">
                        <div>
                            <p class="kicker">Executive Leadership</p>
                            <h2 class="company-section__title" id="executives-heading">Executive Leadership</h2>
                        </div>
                    </div>

                    @foreach ($executiveGroups as $group)
                        <div class="{{ $loop->first ? '' : 'mt-14 border-t border-line pt-14' }}">
                            <p class="u-eyebrow">{{ $group['group']->name }}</p>

                            @if (filled($group['group']->description))
                                <p class="company-section__intro mt-3 max-w-3xl">{{ $group['group']->description }}</p>
                            @endif

                            <div class="leadership-grid mt-8">
                                @foreach ($group['people'] as $person)
                                    @include('company.partials.person-card', ['person' => $person])
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($showGovernance)
            <section class="section section--tight" id="governance" aria-labelledby="governance-heading">
                <div class="site-container" data-reveal>
                    <div class="governance-strip">
                        <div class="company-section__header">
                            <div>
                                <p class="kicker">Governance</p>
                                <h2 class="company-section__title" id="governance-heading">Governance</h2>
                            </div>
                        </div>

                        @if ($board->isNotEmpty())
                            <p class="governance-strip__composition">
                                <span class="governance-strip__label">Board composition</span>
                                <span>{{ $boardCounts['total'] }} {{ \Illuminate\Support\Str::plural('director', $boardCounts['total']) }}</span>
                                @if ($boardCounts['independent'] > 0)
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $boardCounts['independent'] }} independent</span>
                                @endif
                                @if ($boardCounts['nominated'] > 0)
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $boardCounts['nominated'] }} nominated</span>
                                @endif
                            </p>
                        @endif

                        @if ($committees->isNotEmpty())
                            <ul class="governance-strip__committees">
                                @foreach ($committees as $committee)
                                    <li>
                                        <a class="link-line" href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">{{ $committee->name }}</a>
                                        @if ($committee->typeLabel() !== $committee->name)
                                            <span class="text-muted">({{ $committee->typeLabel() }})</span>
                                        @endif
                                        @if ($committee->chair !== null)
                                            <span class="text-muted"> — Chairperson:
                                                @if ($committee->chair->isPublished() && $committee->chair->slug !== null)
                                                    <a class="link-line" href="{{ $committee->chair->publicUrl() }}">{{ $committee->chair->name }}</a>
                                                @else
                                                    {{ $committee->chair->name }}
                                                @endif
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <p class="governance-strip__links">
                            <a class="link-arrow" href="{{ route('governance.index') }}">Corporate Governance</a>
                            <a class="link-arrow" href="{{ route('investors.annual-reports') }}">Annual reports</a>
                            <a class="link-arrow" href="{{ route('investors.disclosures') }}">Disclosures</a>
                        </p>
                    </div>
                </div>
            </section>
        @endif
    @endif

    @php
        $messengers = $board
            ->merge($executiveGroups->flatMap(fn ($group) => $group['people'] ?? []))
            ->filter(fn ($person) => filled($person->message))
            ->values();
    @endphp

    @if ($messengers->isNotEmpty())
        <section class="section">
            <div class="site-container" data-reveal>
                <div class="company-section__header">
                    <div>
                        <p class="kicker">Messages</p>
                        <h2 class="company-section__title">Messages from our leadership</h2>
                    </div>
                </div>

                @foreach ($messengers as $person)
                    <article id="message-{{ $person->id }}" class="grid gap-8 lg:grid-cols-12 lg:gap-12 {{ $loop->first ? 'mt-10' : 'mt-14 border-t border-line pt-14' }}">
                        <div class="lg:col-span-3">
                            <div class="aspect-[4/5] overflow-hidden bg-surface-subtle">
                                @if ($person->photoUrl('medium') !== null)
                                    <img src="{{ $person->photoUrl('medium') }}" alt="{{ $person->photoAltText() }}" class="h-full w-full object-cover object-top" loading="lazy" decoding="async">
                                @else
                                    <span class="flex h-full items-center justify-center font-serif text-6xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="lg:col-span-9">
                            <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                            @if (filled($person->quote))
                                <blockquote class="mt-4 font-serif text-[1.7rem] leading-snug text-balance text-ink">
                                    &ldquo;{{ $person->quote }}&rdquo;
                                </blockquote>
                            @endif

                            <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
                                {!! $person->messageHtml() !!}
                            </div>

                            <p class="mt-7 font-serif text-lg text-ink">{{ $person->name }}</p>
                            <p class="text-sm text-muted">{{ $person->position_title }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ url('/about-us') }}">Back to About us</a>
        </div>
    </section>
@endsection
