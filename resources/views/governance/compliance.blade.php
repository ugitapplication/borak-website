@extends('layouts.site')

@section('content')
    {{-- A photographic hero like the other governance pages: a published
         project's cover under the dark gradient (deep navy when no cover
         exists), breadcrumbs, and the statement's opening as the intro. --}}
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
                    ['label' => 'Governance', 'url' => route('governance.index')],
                    ['label' => 'Compliance'],
                ]" />

                <p class="kicker kicker--on-dark mt-7">Governance</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">Compliance</h1>
                @if (($content ?? null) !== null && filled($content->statement))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ Str::limit(strip_tags($content->statement), 180) }}</p>
                @else
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">Corporate governance compliance of BORAK — the governance statement, code of conduct and board committees.</p>
                @endif
            </div>
        </div>
    </section>

    @php($hasContent = ($content ?? null) !== null && $content->hasPublicContent())

    @if (! $hasContent && $policies->isEmpty() && $committees->isEmpty())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="The Corporate Governance Statement is not published yet"
                    text="The Corporate Governance Statement and Code of Conduct will be published here once they are approved by the board."
                />
            </div>
        </section>
    @else
        @if ($hasContent && filled($content->statementHtml()))
            <section class="section">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Governance framework</p>
                            <h2 class="company-section__title">Corporate Governance Statement</h2>
                        </div>
                        <p class="company-section__intro">The Corporate Governance Statement describes how BORAK is governed, as required for a public limited company.</p>
                    </div>

                    <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft" data-reveal>
                        {!! $content->statementHtml() !!}
                    </div>
                </div>
            </section>
        @endif

        @if ($hasContent && filled($content->frameworkHtml()))
            <section class="section section--subtle">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Compliance</p>
                            <h2 class="company-section__title">Governance framework</h2>
                        </div>
                    </div>

                    <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft" data-reveal>
                        {!! $content->frameworkHtml() !!}
                    </div>
                </div>
            </section>
        @endif

        @if (($boardCount ?? 0) > 0)
            <section class="section">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Board of Directors</p>
                            <h2 class="company-section__title">Board of Directors</h2>
                        </div>
                        <p class="company-section__intro">The board has {{ $boardCount }} {{ $boardCount === 1 ? 'director' : 'directors' }}.</p>
                    </div>

                    <p data-reveal>
                        <a class="link-arrow" href="{{ route('company.leadership') }}#board-of-directors">Meet the board</a>
                    </p>
                </div>
            </section>
        @endif

        @if ($hasContent && $content->document !== null)
            <section class="section section--subtle">
                <div class="site-container">
                    <div class="company-section__header" data-reveal>
                        <div>
                            <p class="kicker">Documents</p>
                            <h2 class="company-section__title">Compliance documents</h2>
                        </div>
                    </div>

                    <div data-reveal>
                        @include('investors.partials.document-list', ['documents' => collect([$content->document])])
                    </div>
                </div>
            </section>
        @endif

        <section class="section">
            <div class="site-container">
                <div class="company-section__header" data-reveal>
                    <div>
                        <p class="kicker">Policies</p>
                        <h2 class="company-section__title">Policies</h2>
                    </div>
                    <p class="company-section__intro">Board-approved policies of BORAK.</p>
                </div>

                @if ($policies->isEmpty())
                    <x-ui.empty-state
                        title="Policies are not published yet"
                        text="Verified policies will be published here once they are approved by the board."
                    />
                @else
                    <div data-reveal>
                        @include('investors.partials.document-list', ['documents' => $policies])
                    </div>
                @endif

                <p class="mt-6" data-reveal>
                    <a class="link-arrow" href="{{ route('governance.policies') }}">All policies</a>
                </p>
            </div>
        </section>

        <section class="section section--subtle">
            <div class="site-container">
                <div class="company-section__header" data-reveal>
                    <div>
                        <p class="kicker">Oversight</p>
                        <h2 class="company-section__title">Board committees</h2>
                    </div>
                    <p class="company-section__intro">The board’s committees oversee audit, nomination and remuneration, investment and risk, and sustainability.</p>
                </div>

                @if ($committees->isEmpty())
                    <x-ui.empty-state
                        title="Committees are not published yet"
                        text="Verified board committees will appear here once they are published in the admin panel."
                    />
                @else
                    <ul class="document-list" data-reveal>
                        @foreach ($committees as $committee)
                            <li class="document-row">
                                <a class="document-row__link" href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">
                                    {{ $committee->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.index') }}">Back to Governance</a>
        </div>
    </section>
@endsection
