@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Governance'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Governance</p>
                <h1 class="company-hero__title">Corporate Governance</h1>
                <p class="company-hero__intro">
                    The board, its committees, policies and compliance of BORAK.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
            <div class="company-section__header">
                <div>
                    <p class="kicker">Board</p>
                    <h2 class="company-section__title">Board committees</h2>
                </div>
                <p class="company-section__intro">Committees of the board, their charters and members.</p>
            </div>

            @if ($committees->isEmpty())
                <x-ui.empty-state
                    title="Committees are not published yet"
                    text="Verified board committees will appear here once they are published in the admin panel."
                />
            @else
                <div class="corporate-grid">
                    @foreach ($committees as $committee)
                        <article class="card card--padded card--interactive">
                            <div class="card__body">
                                <p class="card__meta">{{ $committee->typeLabel() }}</p>
                                <h3 class="card__title"><a href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">{{ $committee->name }}</a></h3>
                                @if (filled($committee->charter))
                                    <p class="card__text">{{ \Illuminate\Support\Str::limit($committee->charter, 160) }}</p>
                                @endif
                                <p class="card__meta card__text--push">
                                    @if ($committee->chair)
                                        @if ($committee->chairRole() !== null)
                                            {{ $committee->chairRole() }}: {{ $committee->chair->name }} ·
                                        @else
                                            {{ $committee->chair->name }} ·
                                        @endif
                                    @endif
                                    {{ $committee->members->count() }} {{ $committee->members->count() === 1 ? 'member' : 'members' }}
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <p>
                <a class="link-arrow" href="{{ route('governance.committees') }}">All committees</a>
            </p>
        </div>
    </section>

    <section class="section section--subtle">
        <div class="site-container">
            <div class="company-section__header">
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
                @include('investors.partials.document-list', ['documents' => $policies])
            @endif

            <p>
                <a class="link-arrow" href="{{ route('governance.policies') }}">All policies</a>
            </p>
            <p>
                <a class="link-arrow" href="{{ route('governance.compliance') }}">Compliance</a>
            </p>
        </div>
    </section>
@endsection
