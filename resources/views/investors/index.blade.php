@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Investor Relations'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Investors</p>
                <h1 class="company-hero__title">Investor Relations</h1>
                <p class="company-hero__intro">
                    Financial results, annual reports, meetings, dividends and disclosures of BORAK.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
            <x-ui.section-heading
                eyebrow="Explore"
                title="Investor information"
                intro="Documents are published here only after they have been verified and approved."
            />

            <div class="corporate-grid">
                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.financials') }}">Financial Results</a></h2>
                        <p class="card__text">Audited and unaudited financial statements.</p>
                        <p class="card__meta card__text--push">{{ $counts['financials'] ?? 0 }} {{ ($counts['financials'] ?? 0) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>

                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.annual-reports') }}">Annual Reports</a></h2>
                        <p class="card__text">Annual reports, including the directors’ report.</p>
                        <p class="card__meta card__text--push">{{ $counts['annual-report'] ?? 0 }} {{ ($counts['annual-report'] ?? 0) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>

                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.agm') }}">Annual General Meetings</a></h2>
                        <p class="card__text">Notices, agendas and minutes of meetings.</p>
                        <p class="card__meta card__text--push">{{ $counts['agm'] ?? 0 }} {{ ($counts['agm'] ?? 0) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>

                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.dividends') }}">Dividends</a></h2>
                        <p class="card__text">Dividend history and announcements.</p>
                        <p class="card__meta card__text--push">{{ $counts['dividend'] ?? 0 }} {{ ($counts['dividend'] ?? 0) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>

                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.shareholding') }}">Shareholding</a></h2>
                        <p class="card__text">Shareholding pattern and share information.</p>
                        <p class="card__meta card__text--push">{{ $counts['shareholding'] ?? 0 }} {{ ($counts['shareholding'] ?? 0) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>

                <article class="card card--padded card--interactive">
                    <div class="card__body">
                        <h2 class="card__title"><a href="{{ route('investors.disclosures') }}">Disclosures &amp; Notices</a></h2>
                        <p class="card__text">Price-sensitive information and other disclosures.</p>
                        <p class="card__meta card__text--push">{{ ($counts['disclosure'] ?? 0) + ($counts['notice'] ?? 0) }} {{ (($counts['disclosure'] ?? 0) + ($counts['notice'] ?? 0)) === 1 ? 'document' : 'documents' }} published</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    @if ($latestFinancials->isNotEmpty() || $latestAnnualReport)
        <section class="section section--subtle">
            <div class="site-container">
                <x-ui.section-heading
                    eyebrow="Latest"
                    title="Latest publications"
                />

                @if ($latestAnnualReport)
                    <h3 class="company-section__title">Annual report</h3>
                    @include('investors.partials.document-list', ['documents' => collect([$latestAnnualReport])])
                @endif

                @if ($latestFinancials->isNotEmpty())
                    <h3 class="company-section__title">Financial results</h3>
                    @include('investors.partials.document-list', ['documents' => $latestFinancials])
                @endif
            </div>
        </section>
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <x-ui.alert title="IPO status">
                {{ $ipoStatus }}
            </x-ui.alert>

            <p>
                <a class="link-arrow" href="{{ route('investors.ipo') }}">IPO information</a>
            </p>
            <p>
                <a class="link-arrow" href="{{ route('investors.contact') }}">Contact investor relations</a>
            </p>
        </div>
    </section>
@endsection
