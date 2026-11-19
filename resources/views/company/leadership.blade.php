@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Company', 'url' => route('company.index')],
                ['label' => 'Leadership'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Company</p>
                <h1 class="company-hero__title">Leadership</h1>
                <p class="company-hero__intro">
                    Board and executive records published by the company.
                </p>
            </div>
        </div>
    </section>

    @if ($groups->isEmpty())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="Leadership profiles are not published yet"
                    text="Verified leadership records will appear here once they are published in the admin panel."
                />
            </div>
        </section>
    @else
        @foreach ($groups as $group)
            <section class="section{{ $loop->even ? ' section--subtle' : '' }}">
                <div class="site-container">
                    <div class="company-section__header">
                        <div>
                            <p class="kicker">{{ $group['type']->label() }}</p>
                            <h2 class="company-section__title">{{ $group['type']->label() }}</h2>
                        </div>
                    </div>

                    <div class="leadership-grid">
                        @foreach ($group['people'] as $person)
                            @include('company.partials.person-card', ['person' => $person])
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('company.index') }}">Back to the company profile</a>
        </div>
    </section>
@endsection
