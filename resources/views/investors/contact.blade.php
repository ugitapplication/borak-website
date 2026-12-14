@extends('layouts.site')

@section('content')
    @php
        $investorName = $settings->investorContactName();
        $investorDesignation = $settings->investorContactDesignation();
        $investorEmail = $settings->investorEmail();
        $investorPhone = $settings->investorPhone();
        $registeredAddress = $settings->registeredAddress();
    @endphp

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
                @if ($hasInvestorContact)
                    {{-- Every detail below comes from Site settings; a field
                         left empty is simply not shown, never filled in. --}}
                    <div class="inv-section-head">
                        <p class="kicker">Investor relations</p>
                        <h2 class="inv-section-head__title">Speak to investor relations</h2>
                        <p class="inv-section-head__intro">Shareholder and investor queries are handled by the contact below. Please include your shareholder details so the team can help you quickly.</p>
                    </div>

                    <div class="mt-10 grid gap-4 md:grid-cols-2">
                        @if (filled($investorName))
                            <div class="border border-line bg-surface p-6 md:p-7">
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-muted uppercase">Investor relations contact</p>
                                <p class="mt-3 font-serif text-2xl leading-tight text-ink">{{ $investorName }}</p>

                                @if (filled($investorDesignation))
                                    <p class="mt-1.5 text-sm text-muted">{{ $investorDesignation }}</p>
                                @endif
                            </div>
                        @endif

                        @if (filled($investorEmail))
                            <div class="border border-line bg-surface p-6 md:p-7">
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-muted uppercase">Email</p>
                                <a href="mailto:{{ $investorEmail }}" class="mt-3 block break-words font-serif text-2xl leading-tight text-ink underline decoration-line underline-offset-4 transition-colors hover:text-brand-500 hover:decoration-brand-500">{{ $investorEmail }}</a>
                            </div>
                        @endif

                        @if (filled($investorPhone))
                            <div class="border border-line bg-surface p-6 md:p-7">
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-muted uppercase">Phone</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $investorPhone) }}" class="mt-3 block font-serif text-2xl leading-tight text-ink underline decoration-line underline-offset-4 transition-colors hover:text-brand-500 hover:decoration-brand-500">{{ $investorPhone }}</a>
                            </div>
                        @endif

                        @if (filled($registeredAddress))
                            <div class="border border-line bg-surface p-6 md:p-7">
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-muted uppercase">Registered office</p>
                                <p class="mt-3 text-base leading-7 text-ink">{{ $registeredAddress }}</p>
                            </div>
                        @endif
                    </div>
                @else
                    {{-- No investor contact detail is configured: the honest
                         empty state stays, and a draft is never simulated. --}}
                    <x-ui.empty-state
                        title="Investor relations contact details are not published yet"
                        text="Verified contact details for investor relations will be published here once they are supplied by the Company Secretary."
                    />
                @endif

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
