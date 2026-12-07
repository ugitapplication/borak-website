@extends('layouts.site')

@section('content')
    <div class="inv-page">
        {{-- ERA hero: dark navy, the featured project cover under a dark
             gradient when one exists, deep navy when it does not. --}}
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
                        ['label' => 'Investor Relations', 'url' => route('investors.index')],
                        ['label' => 'Contact'],
                    ]" />

                    <p class="kicker kicker--on-dark mt-7">Investor Relations</p>
                    <h1 class="inv-hero__title">Contact Investor Relations</h1>
                    <p class="inv-hero__intro">How to reach BORAK investor relations.</p>
                </div>
            </div>
        </section>

        <section class="section inv-arch">
            <div class="site-container">
                <x-ui.empty-state
                    title="Investor relations contact details are not published yet"
                    text="Verified contact details for investor relations will be published here once they are supplied by the Company Secretary."
                />

                <div class="mt-10 text-center">
                    <a class="inv-pill" href="{{ route('contact') }}">
                        <span class="inv-pill__fill" aria-hidden="true"></span>
                        <span class="inv-pill__label">
                            <span>Contact the company</span>
                            <span aria-hidden="true">Contact the company</span>
                        </span>
                    </a>
                </div>
            </div>
        </section>

        <section class="section section--tight">
            <div class="site-container">
                <a class="inv-back" href="{{ route('investors.index') }}">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 8H3" /><path d="m7 4-4 4 4 4" /></svg>
                    Back to Investor Relations
                </a>
            </div>
        </section>
    </div>
@endsection
