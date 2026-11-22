@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Governance', 'url' => route('governance.index')],
                ['label' => 'Compliance'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Governance</p>
                <h1 class="company-hero__title">Compliance</h1>
                <p class="company-hero__intro">
                    Corporate governance compliance of BORAK — the governance statement, code of conduct and board committees.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
            <div class="company-section__header">
                <div>
                    <p class="kicker">Governance framework</p>
                    <h2 class="company-section__title">Corporate Governance Statement</h2>
                </div>
                <p class="company-section__intro">The Corporate Governance Statement describes how BORAK is governed, as required for a public limited company.</p>
            </div>

            @if ($policies->isEmpty())
                <x-ui.empty-state
                    title="The Corporate Governance Statement is not published yet"
                    text="The Corporate Governance Statement and Code of Conduct will be published here once they are approved by the board."
                />
            @else
                @include('investors.partials.document-list', ['documents' => $policies])
            @endif
        </div>
    </section>

    <section class="section section--subtle">
        <div class="site-container">
            <div class="company-section__header">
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
                <ul class="document-list">
                    @foreach ($committees as $committee)
                        <li class="document-row">
                            <a class="document-row__link" href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">
                                {{ $committee->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <p>
                <a class="link-arrow" href="{{ route('governance.policies') }}">All policies</a>
            </p>
        </div>
    </section>
@endsection
