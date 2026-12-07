@extends('layouts.site')

@section('content')
    <div class="inv-page">
        {{-- ERA hero: dark navy, the featured project cover under a dark
             gradient when one exists, breadcrumbs, kicker, Gloock title,
             and the two actions that matter most. --}}
        <section class="inv-hero">
            @if (($heroImage ?? null) !== null)
                <div class="absolute inset-0" aria-hidden="true">
                    <x-ui.image
                        :media="$heroImage"
                        :alt="''"
                        sizes="100vw"
                        :placeholder="false"
                        class="h-full w-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-r from-era-navy/95 via-era-navy/60 to-era-navy/20"></div>
                    <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-era-navy/80 to-transparent"></div>
                </div>
            @endif

            <div class="site-container relative">
                <div class="inv-hero__content max-w-3xl" data-reveal>
                    <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                        ['label' => 'Home', 'url' => url('/')],
                        ['label' => 'Investor Relations'],
                    ]" />

                    <p class="kicker kicker--on-dark mt-7">Investor Relations</p>
                    <h1 class="inv-hero__title">Investor Relations</h1>
                    <p class="inv-hero__intro">
                        Financial results, annual reports, meetings, dividends and disclosures of BORAK.
                    </p>

                    <div class="inv-hero__actions">
                        <a class="inv-pill inv-pill--light" href="#investor-sections">
                            <span class="inv-pill__fill" aria-hidden="true"></span>
                            <span class="inv-pill__label">
                                <span>Explore documents</span>
                                <span aria-hidden="true">Explore documents</span>
                            </span>
                        </a>
                        @if ($latestFinancials->isNotEmpty() || $latestAnnualReport)
                            <a class="inv-pill inv-pill--light" href="#latest-publications">
                                <span class="inv-pill__fill" aria-hidden="true"></span>
                                <span class="inv-pill__label">
                                    <span>Latest publications</span>
                                    <span aria-hidden="true">Latest publications</span>
                                </span>
                            </a>
                        @endif
                    </div>

                    @php
                        $totalPublished = array_sum($counts);
                    @endphp
                    <div class="inv-hero__stat">
                        <span class="inv-hero__stat-number">{{ $totalPublished }}</span>
                        <span class="inv-hero__stat-label">{{ $totalPublished === 1 ? 'document published' : 'documents published' }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Investor information: the six categories as editorial cards.
             The dome echoes the homepage arch; the hero padding clears it. --}}
        <section class="section inv-arch" id="investor-sections">
            <div class="site-container">
                <div class="inv-section-head" data-reveal>
                    <p class="kicker">Explore</p>
                    <h2 class="inv-section-head__title">Investor information</h2>
                    <p class="inv-section-head__intro">Documents are published here only after they have been verified and approved.</p>
                </div>

                <div class="inv-categories">
                    @php
                        $categories = [
                            ['route' => 'investors.financials', 'title' => 'Financial Results', 'text' => 'Audited and unaudited financial statements.', 'count' => $counts['financials'] ?? 0],
                            ['route' => 'investors.annual-reports', 'title' => 'Annual Reports', 'text' => 'Annual reports, including the directors’ report.', 'count' => $counts['annual-report'] ?? 0],
                            ['route' => 'investors.agm', 'title' => 'Annual General Meetings', 'text' => 'Notices, agendas and minutes of meetings.', 'count' => $counts['agm'] ?? 0],
                            ['route' => 'investors.dividends', 'title' => 'Dividends', 'text' => 'Dividend history and announcements.', 'count' => $counts['dividend'] ?? 0],
                            ['route' => 'investors.shareholding', 'title' => 'Shareholding', 'text' => 'Shareholding pattern and share information.', 'count' => $counts['shareholding'] ?? 0],
                            ['route' => 'investors.disclosures', 'title' => 'Disclosures & Notices', 'text' => 'Price-sensitive information and other disclosures.', 'count' => ($counts['disclosure'] ?? 0) + ($counts['notice'] ?? 0)],
                        ];
                    @endphp
                    @foreach ($categories as $index => $category)
                        <a class="inv-category" href="{{ route($category['route']) }}" data-reveal>
                            <span class="inv-category__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="inv-category__title">{{ $category['title'] }}</h3>
                            <p class="inv-category__text">{{ $category['text'] }}</p>
                            <span class="inv-category__foot">
                                <span class="inv-category__count">{{ $category['count'] }} {{ $category['count'] === 1 ? 'document' : 'documents' }} published</span>
                                <span class="inv-category__arrow" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10" /><path d="m9 4 4 4-4 4" /></svg>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($latestFinancials->isNotEmpty() || $latestAnnualReport)
            <section class="section" id="latest-publications">
                <div class="site-container">
                    <div class="inv-section-head" data-reveal>
                        <p class="kicker">Latest</p>
                        <h2 class="inv-section-head__title">Latest publications</h2>
                    </div>

                    <div class="mt-10 space-y-10">
                        @if ($latestAnnualReport)
                            <div data-reveal>
                                <h3 class="company-section__title">Annual report</h3>
                                @include('investors.partials.document-list', ['documents' => collect([$latestAnnualReport])])
                            </div>
                        @endif

                        @if ($latestFinancials->isNotEmpty())
                            <div data-reveal>
                                <h3 class="company-section__title">Financial results</h3>
                                @include('investors.partials.document-list', ['documents' => $latestFinancials])
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- IPO status: the configured wording, presented honestly.
             The wording is unverified and needs Company Secretary
             confirmation; nothing is added to it here. --}}
        <section class="section section--tight">
            <div class="site-container">
                <div class="inv-status" data-reveal>
                    <p class="inv-status__title">IPO status</p>
                    <p class="inv-status__text">{{ $ipoStatus }}</p>
                    <div class="inv-status__actions">
                        <a class="inv-pill" href="{{ route('investors.ipo') }}">
                            <span class="inv-pill__fill" aria-hidden="true"></span>
                            <span class="inv-pill__label">
                                <span>IPO information</span>
                                <span aria-hidden="true">IPO information</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Closing CTA: dark navy band, one clear action. --}}
        <section class="section inv-cta">
            <div class="site-container">
                <div class="max-w-3xl" data-reveal>
                    <h2 class="inv-cta__title">Talk to investor relations</h2>
                    <p class="inv-cta__text">Questions about results, reports, meetings or disclosures — reach the investor relations team.</p>
                    <div class="inv-cta__actions">
                        <a class="inv-pill inv-pill--light" href="{{ route('investors.contact') }}">
                            <span class="inv-pill__fill" aria-hidden="true"></span>
                            <span class="inv-pill__label">
                                <span>Contact investor relations</span>
                                <span aria-hidden="true">Contact investor relations</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
