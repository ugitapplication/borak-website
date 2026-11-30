@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Governance', 'url' => route('governance.index')],
                ['label' => 'Committees'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Governance</p>
                <h1 class="company-hero__title">Board Committees</h1>
                <p class="company-hero__intro">
                    Committees of the board of BORAK, their charters and members.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="site-container">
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
                                <h2 class="card__title"><a href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">{{ $committee->name }}</a></h2>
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
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.index') }}">Back to Governance</a>
        </div>
    </section>
@endsection
