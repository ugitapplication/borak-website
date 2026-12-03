@extends('layouts.site')

@section('content')
    @if ($documentLibrary ?? false)
        {{-- Template A document library: a photographic hero like /governance —
             a published project's cover under the dark gradient (deep navy
             when no cover exists), breadcrumbs, and the page intro. --}}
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
                        ['label' => 'Investor Relations', 'url' => route('investors.index')],
                        ['label' => $title],
                    ]" />

                    <p class="kicker kicker--on-dark mt-7">Investor Relations</p>
                    <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $title }}</h1>
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $intro }}</p>
                </div>
            </div>
        </section>
    @else
        <section class="company-hero company-hero--compact">
            <div class="site-container">
                <x-ui.breadcrumb :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => 'Investor Relations', 'url' => route('investors.index')],
                    ['label' => $title],
                ]" />

                <div class="company-hero__content">
                    <p class="kicker">Investor Relations</p>
                    <h1 class="company-hero__title">{{ $title }}</h1>
                    <p class="company-hero__intro">{{ $intro }}</p>
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="site-container">
            @if (filled($notice))
                <x-ui.alert title="Status">
                    {{ $notice }}
                </x-ui.alert>
            @endif

            @if ($documents->isEmpty())
                <x-ui.empty-state :title="$emptyTitle" :text="$emptyText" />
            @elseif ($documentLibrary ?? false)
                @include('investors.partials.document-library', ['yearGroups' => $yearGroups])
            @else
                @include('investors.partials.document-list', ['documents' => $documents])
            @endif
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('investors.index') }}">Back to Investor Relations</a>
        </div>
    </section>
@endsection
