@extends('layouts.site')

@section('content')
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
                    ['label' => $sectionLabel, 'url' => route('governance.index')],
                    ['label' => $document->title],
                ]" />

                <p class="kicker kicker--on-dark mt-7">{{ $document->type?->name ?? $sectionLabel }}</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $document->title }}</h1>
            </div>
        </div>
    </section>

    @if (filled($document->description))
        <section class="section">
            <div class="site-container">
                <div class="prose max-w-3xl" data-reveal>
                    {!! $document->descriptionHtml() !!}
                </div>
            </div>
        </section>
    @endif

    <section class="section {{ filled($document->description) ? 'section--subtle' : '' }}">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Document</p>
                    <h2 class="company-section__title">Read the full document</h2>
                </div>
            </div>

            <div data-reveal>
                @include('investors.partials.document-list', ['documents' => collect([$document])])
            </div>
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ route('governance.index') }}">Back to Governance</a>
        </div>
    </section>
@endsection
