@extends('layouts.site')

@php
    use App\Models\Media;

    // Word-masked headline (the shared data-word-reveal system, as on
    // the Landowners page): "Find your" on its own line, "address."
    // below.
    $headingFirst = ['Find', 'your'];
    $headingRest = ['address.'];
@endphp

@section('content')
    {{-- Buyers page (ERA roadmap, final item): the same fixed-code
         pattern as the Landowners page — copy in code, enquiry inbox,
         contact channels, project list and hero photograph dynamic.
         Prices are never shown: Borak sells on "enquire for price",
         so the calculator works from a price per sq ft the visitor
         enters. No booking percentage, allotment days, defect-care
         months or testimonials are claimed anywhere here. --}}
    <div class="buyers-era">
    {{-- Photographic hero: a Borak living room under the dark gradient,
         breadcrumbs, the statement, and the finder — search that GETs
         to the projects list. The photograph is the Media Library
         record "Buyers — Hero" when one exists, otherwise the bundled
         photograph. --}}
    <section class="buyers-era__hero relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
        @if (($heroImage ?? null) !== null)
            <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    loading="eager"
                    fetchpriority="high"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover object-[50%_50%]"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @else
            <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <img
                    src="{{ asset('images/buyers-hero.jpg') }}"
                    alt=""
                    width="1920"
                    height="1281"
                    loading="eager"
                    fetchpriority="high"
                    decoding="async"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover object-[50%_50%]"
                >
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl pt-32 pb-14 md:pt-40 md:pb-20" data-hero-content>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[['label' => 'Home', 'url' => url('/')], ['label' => 'Buyers']]" />

                <p class="kicker kicker--on-dark mt-7">For Buyers</p>
                <h1 class="buyers-era__hero-title mt-3 font-normal text-balance" data-word-reveal><span class="block">@foreach ($headingFirst as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 340 + $loop->index * 70 }}ms">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span> <span class="block">@foreach ($headingRest as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 480 + $loop->index * 70 }}ms }}">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span></h1>

                <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">Borak homes and workplaces across Dhaka, built since 1991. Walk the site, see the papers, and ask the sales team anything — before you sign anything.</p>

                <form method="GET" action="{{ route('projects.index') }}" class="buyers-era__finder mt-8 flex max-w-xl flex-col gap-3 sm:flex-row" role="search">
                    <label for="buyers-search" class="sr-only">Search projects</label>
                    <input
                        id="buyers-search"
                        name="search"
                        type="search"
                        placeholder="Search by name, area or project…"
                        value="{{ request('search') }}"
                        class="min-h-12 flex-1 border border-white/30 bg-white/10 px-4 text-[15px] text-on-dark placeholder:text-on-dark-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                    <button
                        type="submit"
                        class="inline-flex min-h-12 items-center justify-center bg-surface px-6 text-sm font-semibold text-ink transition-colors hover:bg-surface/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        Show projects
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- What a buyer can count on: four promises written to match what
         the Landowners page already says in public — nothing more. --}}
    <section class="section" aria-labelledby="promise-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Why Borak</p>
                    <h2 id="promise-heading" class="buyers-era__section-title">Buy with your eyes open</h2>
                </div>
                <p class="company-section__intro">The same straight dealing we offer landowners — see it first, get it in writing, and ask anything.</p>
            </div>

            <ol class="mt-2">
                @foreach ($promiseItems as $item)
                    <li class="buyers-era__trust-row flex gap-5 border-t border-line py-6 first:border-t-0 first:pt-0 md:gap-8" style="--reveal-delay: {{ $loop->index * 60 }}ms" data-reveal>
                        <span class="buyers-era__num text-brand-600">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="buyers-era__item-title">{{ $item['title'] }}</h3>
                            <p class="mt-2 max-w-2xl leading-relaxed text-ink-soft">{{ $item['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Project explorer: published CMS projects only, with category
         chips resolved from the CMS — a category with no published
         project renders no chip. Cards link to the project detail
         page; every card says "Price on request" because Borak sells
         on enquire-for-price. --}}
    <section class="section section--subtle" id="projects" aria-labelledby="explorer-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Find your home</p>
                    <h2 id="explorer-heading" class="buyers-era__section-title">Residences & commercial spaces across Dhaka</h2>
                </div>
                <p class="company-section__intro">Every project below is published in the CMS. Pricing is confirmed by the sales team — ask for it in writing.</p>
            </div>

            @if ($projects->isNotEmpty())
                @if ($categories->isNotEmpty())
                    <div class="mt-8 flex flex-wrap gap-2" role="group" aria-label="Filter projects by category" data-buyers-filters>
                        <button
                            type="button"
                            class="rounded-full border border-ink bg-ink px-4 py-2 text-[13px] font-semibold text-surface transition-colors hover:bg-transparent hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            aria-pressed="true"
                            data-buyers-filter="all"
                        >All</button>
                        @foreach ($categories as $category)
                            <button
                                type="button"
                                class="rounded-full border border-line bg-surface px-4 py-2 text-[13px] font-semibold text-ink transition-colors hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                aria-pressed="false"
                                data-buyers-filter="{{ $category->slug }}"
                                data-buyers-filter-name="{{ $category->name }}"
                            >{{ $category->name }}</button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-10 grid gap-x-5 gap-y-12 sm:grid-cols-2 lg:grid-cols-3" data-buyers-grid>
                    @foreach ($projects as $project)
                        <div
                            data-buyers-card
                            data-category="{{ $project->category?->slug ?? '' }}"
                            data-reveal
                            @if (! $loop->first) style="transition-delay: {{ min($loop->index, 5) * 70 }}ms" @endif
                        >
                            @include('projects.partials.showcase-card', [
                                'project' => $project,
                                'showExcerpt' => true,
                            ])
                            <p class="mt-3 text-[13px] font-semibold tracking-[0.08em] text-muted uppercase">Price on request</p>
                        </div>
                    @endforeach
                </div>

                <div class="mt-10 hidden border border-line bg-surface px-6 py-10 text-center" data-buyers-empty>
                    <p class="font-serif text-xl text-ink">No <span data-buyers-empty-name>projects</span> here yet.</p>
                    <p class="mt-2 text-sm text-muted">Browse the full list instead — every project page shows its own details.</p>
                    <a href="{{ route('projects.index') }}" class="link-line mt-4 inline-block text-sm font-medium text-accent">View all projects</a>
                </div>
            @else
                <div class="mt-10 border border-line bg-surface px-6 py-10 text-center">
                    <p class="font-serif text-xl text-ink">No published projects yet.</p>
                    <p class="mt-2 text-sm text-muted">The sales team can still show you what is coming — talk to them, or browse the full list.</p>
                    <a href="{{ route('projects.index') }}" class="link-line mt-4 inline-block text-sm font-medium text-accent">View all projects</a>
                </div>
            @endif
        </div>
    </section>

    {{-- Payment calculator: input-driven, because the CMS holds no
         prices. The visitor enters the price per sq ft the sales team
         quoted them; the maths is the prototype's (total, down,
         monthly instalment, standard amortisation EMI) with the
         invented parking tiers left out. --}}
    <section class="bg-surface-dark text-on-dark" id="calculator" aria-labelledby="calculator-heading" data-header-theme="dark">
        <div class="site-container py-14 md:py-20">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="u-eyebrow u-eyebrow--on-dark">Plan your payments</p>
                    <h2 data-reveal="blur" id="calculator-heading" class="buyers-era__section-title buyers-era__section-title--on-dark">Work out what it costs you</h2>
                </div>
                <p class="company-section__intro text-on-dark-muted">Choose a project, enter the price per square foot the sales team quoted you, and see a total, a down payment and a monthly figure — instantly.</p>
            </div>

            <div data-buyers-calculator class="mt-10 grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    @if ($projects->isNotEmpty())
                        <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Project</p>
                        <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Choose a project for the calculator" data-buyers-calc-projects>
                            @foreach ($projects as $project)
                                <button
                                    type="button"
                                    class="rounded-full border border-white/30 bg-transparent px-4 py-2 text-[13px] font-semibold text-on-dark transition-colors hover:border-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    aria-pressed="false"
                                    data-buyers-calc-project="{{ $project->name }}"
                                >{{ $project->name }}</button>
                            @endforeach
                        </div>
                        <p class="mt-3 text-sm text-on-dark-muted" data-buyers-calc-project-note>Every Borak project is price on request — the sales team confirms your price in writing.</p>
                    @endif

                    <div class="mt-8 space-y-8">
                        <div>
                            <label for="buyers-calc-size" class="flex items-baseline justify-between text-sm font-medium text-on-dark">
                                <span>Apartment size</span>
                                <span class="font-semibold text-on-dark" data-buyers-calc-size-value>1,200 sq ft</span>
                            </label>
                            <input
                                id="buyers-calc-size"
                                type="range"
                                min="500"
                                max="5000"
                                step="50"
                                value="1200"
                                data-buyers-calc-size
                                class="mt-3 w-full accent-[#0F298F]"
                            >
                            <p class="mt-1 flex justify-between text-xs text-on-dark-muted"><span>500 sq ft</span><span>5,000 sq ft</span></p>
                        </div>

                        <div>
                            <label for="buyers-calc-price" class="block text-sm font-medium text-on-dark">Price per sq ft (৳) — the figure the sales team quoted you</label>
                            <input
                                id="buyers-calc-price"
                                type="number"
                                min="0"
                                step="100"
                                inputmode="numeric"
                                placeholder="e.g. 25000"
                                data-buyers-calc-price
                                class="mt-2 min-h-11 w-full border border-white/30 bg-white/10 px-3 py-2.5 text-sm text-on-dark placeholder:text-on-dark-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            >
                        </div>

                        <div>
                            <label for="buyers-calc-down" class="flex items-baseline justify-between text-sm font-medium text-on-dark">
                                <span>Down payment</span>
                                <span class="font-semibold text-on-dark" data-buyers-calc-down-value>20%</span>
                            </label>
                            <input
                                id="buyers-calc-down"
                                type="range"
                                min="10"
                                max="50"
                                step="5"
                                value="20"
                                data-buyers-calc-down
                                class="mt-3 w-full accent-[#0F298F]"
                            >
                            <p class="mt-1 flex justify-between text-xs text-on-dark-muted"><span>10%</span><span>50%</span></p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-on-dark" id="buyers-calc-mode-label">How do you want to pay?</p>
                            <div class="mt-2 flex flex-wrap gap-2" role="group" aria-labelledby="buyers-calc-mode-label" data-buyers-calc-mode>
                                <button
                                    type="button"
                                    class="rounded-full border border-white bg-white px-4 py-2 text-[13px] font-semibold text-ink transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    aria-pressed="true"
                                    data-buyers-calc-mode-btn="instalments"
                                >Instalments</button>
                                <button
                                    type="button"
                                    class="rounded-full border border-white/30 bg-transparent px-4 py-2 text-[13px] font-semibold text-on-dark transition-colors hover:border-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    aria-pressed="false"
                                    data-buyers-calc-mode-btn="loan"
                                >Home loan</button>
                            </div>
                        </div>

                        <div data-buyers-calc-instalments>
                            <label for="buyers-calc-months" class="flex items-baseline justify-between text-sm font-medium text-on-dark">
                                <span>Pay over</span>
                                <span class="font-semibold text-on-dark" data-buyers-calc-months-value>24 months</span>
                            </label>
                            <input
                                id="buyers-calc-months"
                                type="range"
                                min="12"
                                max="48"
                                step="1"
                                value="24"
                                data-buyers-calc-months
                                class="mt-3 w-full accent-[#0F298F]"
                            >
                            <p class="mt-1 flex justify-between text-xs text-on-dark-muted"><span>12 months</span><span>48 months</span></p>
                        </div>

                        <div data-buyers-calc-loan hidden>
                            <div class="grid gap-6 sm:grid-cols-2">
                                <div>
                                    <label for="buyers-calc-interest" class="flex items-baseline justify-between text-sm font-medium text-on-dark">
                                        <span>Interest (per year)</span>
                                        <span class="font-semibold text-on-dark" data-buyers-calc-interest-value>11%</span>
                                    </label>
                                    <input
                                        id="buyers-calc-interest"
                                        type="range"
                                        min="8"
                                        max="14"
                                        step="0.25"
                                        value="11"
                                        data-buyers-calc-interest
                                        class="mt-3 w-full accent-[#0F298F]"
                                    >
                                    <p class="mt-1 flex justify-between text-xs text-on-dark-muted"><span>8%</span><span>14%</span></p>
                                </div>
                                <div>
                                    <label for="buyers-calc-tenure" class="flex items-baseline justify-between text-sm font-medium text-on-dark">
                                        <span>Loan tenure</span>
                                        <span class="font-semibold text-on-dark" data-buyers-calc-tenure-value>20 years</span>
                                    </label>
                                    <input
                                        id="buyers-calc-tenure"
                                        type="range"
                                        min="5"
                                        max="25"
                                        step="1"
                                        value="20"
                                        data-buyers-calc-tenure
                                        class="mt-3 w-full accent-[#0F298F]"
                                    >
                                    <p class="mt-1 flex justify-between text-xs text-on-dark-muted"><span>5 years</span><span>25 years</span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="buyers-era__calc-results p-6 md:p-8" data-buyers-calc-results>
                        <p class="text-[11px] font-semibold tracking-[0.22em] uppercase" data-buyers-calc-results-label>Your estimate</p>
                        <dl class="mt-6 space-y-5">
                            <div class="flex items-baseline justify-between gap-4 border-b border-line pb-5">
                                <dt class="text-sm">Total price</dt>
                                <dd class="buyers-era__calc-figure" data-buyers-calc-total>—</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-4 border-b border-line pb-5">
                                <dt class="text-sm">Down payment</dt>
                                <dd class="buyers-era__calc-figure" data-buyers-calc-down-amount>—</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-4">
                                <dt class="text-sm" data-buyers-calc-monthly-label>Monthly instalment</dt>
                                <dd class="buyers-era__calc-figure buyers-era__calc-figure--large" data-buyers-calc-monthly>—</dd>
                            </div>
                        </dl>
                        <p class="mt-6 text-sm leading-6" data-buyers-calc-hint>Enter the price per square foot the sales team quoted you, and the figures appear here.</p>
                        <p class="mt-4 text-[13px] leading-6 text-muted">These figures come from the numbers you enter. Nothing here is a Borak price or payment term — the sales team confirms your written quote.</p>
                        <a href="#visit" class="link-arrow mt-6 inline-block text-sm font-medium">Use this in your visit request</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Build standard: only the three facts the site already states
         in public. Fire safety, windows, lifts and solar are not
         listed — they are unverified. --}}
    <section class="section section--subtle" aria-labelledby="standard-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Build standard</p>
                    <h2 id="standard-heading" class="buyers-era__section-title">What is inside the walls</h2>
                </div>
                <p class="company-section__intro">Three things we will stand behind — the rest, ask us to show you.</p>
            </div>

            <ol class="mt-10 grid gap-10 md:grid-cols-3 md:gap-8">
                @foreach ($buildStandardItems as $item)
                    <li class="buyers-era__step" style="--reveal-delay: {{ $loop->index * 80 }}ms" data-reveal>
                        <p class="buyers-era__step-num text-brand-600">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</p>
                        <h3 class="buyers-era__item-title mt-4">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-7 text-muted">{{ $item['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Journey: steps only — no figures, no timelines. --}}
    <section class="section" aria-labelledby="journey-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Your journey</p>
                    <h2 id="journey-heading" class="buyers-era__section-title">From first visit to your keys</h2>
                </div>
                <p class="company-section__intro">Six steps, in order. The figures for your project — booking amount, schedule, dates — are confirmed in writing as you go.</p>
            </div>

            <ol class="mt-10 grid gap-10 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                @foreach ($journeySteps as $step)
                    <li class="buyers-era__step" style="--reveal-delay: {{ $loop->index * 80 }}ms" data-reveal>
                        <p class="buyers-era__step-num text-brand-600">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</p>
                        <h3 class="buyers-era__item-title mt-4">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-7 text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Buying from abroad: a short band, framed as "talk to the sales
         team about" — the service is not asserted as a fact, and the
         band needs Sales confirmation before go-live. --}}
    <section class="bg-brand-600 text-on-dark" aria-labelledby="abroad-heading" data-header-theme="dark">
        <div class="site-container py-12 md:py-16">
            <div class="grid items-center gap-8 lg:grid-cols-12" data-reveal>
                <div class="lg:col-span-8">
                    <p class="u-eyebrow u-eyebrow--on-dark">Buying from abroad</p>
                    <h2 id="abroad-heading" class="buyers-era__section-title buyers-era__section-title--on-dark">Buying from Dubai, London or Toronto?</h2>
                    <p class="mt-4 max-w-2xl text-base leading-7 text-on-dark-muted">Talk to the sales team about a video tour of the project, paying by remittance, and signing through a power of attorney attested at a Bangladesh embassy or consulate.</p>
                </div>
                <div class="lg:col-span-4 lg:text-right">
                    <a href="#visit" class="link-line text-[15px] font-medium text-on-dark">Book a video tour</a>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ: honest answers only — no booking percentage, allotment
         days or defect-care months are promised. --}}
    <section class="border-t border-line bg-surface-subtle" aria-labelledby="buyers-faq-heading" data-header-theme="light">
        <div class="site-container grid gap-10 py-14 md:py-20 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="u-eyebrow">Questions</p>
                <h2 data-reveal="blur" id="buyers-faq-heading" class="buyers-era__section-title">Good questions, straight answers</h2>
                <p class="mt-4 max-w-sm text-[15px] leading-7 text-muted">The things buyers ask before booking — including the ones other developers prefer to skip.</p>
            </div>

            <div class="lg:col-span-8">
                @foreach ($faqs as $faq)
                    <details class="buyers-era__faq-item group border-t border-line py-5 first:border-t-0 first:pt-0">
                        <summary class="buyers-era__faq-question cursor-pointer text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $faq['question'] }}</summary>
                        <p class="mt-2 max-w-2xl text-[15px] leading-7 text-muted">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- The visit: every direct channel on the left, the visit form as
         a cream card on the right — the same language as the contact
         hub and the landowners page. Submissions land in the Enquiries
         inbox with purpose "site_visit"; the chosen day and slot ride
         in the stored message. --}}
    <section id="visit" class="bg-surface-dark text-on-dark" aria-labelledby="visit-heading" data-header-theme="dark">
        <div class="site-container py-14 md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <p class="u-eyebrow u-eyebrow--on-dark">Book a site visit</p>
                    <h2 data-reveal="blur" id="visit-heading" class="buyers-era__section-title buyers-era__section-title--on-dark mt-4">Walk the site before you sign</h2>
                    <p class="mt-4 max-w-md text-base leading-7 text-on-dark-muted">
                        Pick a day and a time, and the sales team will meet you at the project — or reach us directly:
                    </p>

                    <ul class="mt-10 space-y-7">
                        @if (filled($contact['phone'] ?? null))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Call the sales team</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="buyers-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['phone'] }}</a>
                            </li>
                        @endif

                        @if (filled($whatsappUrl))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">WhatsApp</p>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="buyers-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['whatsapp'] ?? 'WhatsApp us' }}</a>
                                <p class="mt-1 text-sm text-on-dark-muted">Message us any time; we reply during office hours.</p>
                            </li>
                        @endif

                        @if (filled($contact['email'] ?? null))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Email</p>
                                <a href="mailto:{{ $contact['email'] }}" class="buyers-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['email'] }}</a>
                            </li>
                        @endif

                        @if (filled($contact['address'] ?? null))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Head office</p>
                                <address class="mt-1.5 text-base leading-7 text-on-dark/85 not-italic">{{ $contact['address'] }}</address>
                            </li>
                        @endif
                    </ul>
                </div>

                <div class="lg:col-span-7">
                    <div class="buyers-era__form-card p-6 text-ink md:p-9">
                        <h3 class="buyers-era__form-title font-normal">Book a site visit</h3>

                        @if (session('enquiry_sent'))
                            <p class="mt-6 border border-accent bg-surface-subtle px-5 py-4 text-sm font-medium text-ink" role="status">
                                Thank you — your visit is requested. The sales team will call you to confirm the day and time.
                            </p>
                        @else
                            <form method="POST" action="{{ route('enquiries.store') }}" class="mt-6 grid gap-5" data-buyers-visit-form>
                                @csrf

                                <input type="hidden" name="purpose" value="site_visit">
                                <input type="hidden" name="source_page" value="/buyers">
                                <input type="hidden" name="visit_date" data-visit-date value="{{ old('visit_date') }}">
                                <input type="hidden" name="visit_slot" data-visit-slot value="{{ old('visit_slot') }}">

                                <div>
                                    <label for="buyers-visit-project" class="block text-sm font-medium text-ink">Which project? (optional)</label>
                                    <select
                                        id="buyers-visit-project"
                                        name="project_id"
                                        class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                        <option value="">Not sure yet — show me what fits</option>
                                        @foreach ($projects as $project)
                                            <option value="{{ $project->getKey() }}" @selected((int) old('project_id') === $project->getKey())>{{ $project->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('project_id')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <p class="text-sm font-medium text-ink" id="buyers-visit-day-label">Pick a day <span class="font-normal text-muted">— the next 14 days</span></p>
                                    <div class="mt-2 flex flex-wrap gap-2" role="group" aria-labelledby="buyers-visit-day-label" data-visit-days>
                                        <noscript><p class="text-sm text-muted">Enable JavaScript to pick a day, or call the sales team instead.</p></noscript>
                                    </div>
                                    <p class="mt-2 hidden text-sm text-red-700" role="alert" data-visit-day-error>Please pick a day for your visit.</p>
                                </div>

                                <div>
                                    <p class="text-sm font-medium text-ink" id="buyers-visit-slot-label">Pick a time</p>
                                    <div class="mt-2 flex flex-wrap gap-2" role="group" aria-labelledby="buyers-visit-slot-label" data-visit-slots>
                                        <noscript><p class="text-sm text-muted">Enable JavaScript to pick a time, or call the sales team instead.</p></noscript>
                                    </div>
                                    <p class="mt-2 text-[13px] text-muted" data-visit-slot-note>Visits run 10:00–16:30. On Fridays, after Jumu'ah only — 15:00 and 16:30.</p>
                                    <p class="mt-2 hidden text-sm text-red-700" role="alert" data-visit-slot-error>Please pick a time for your visit.</p>
                                </div>

                                <div>
                                    <label for="buyers-visit-name" class="block text-sm font-medium text-ink">Your name</label>
                                    <input
                                        id="buyers-visit-name"
                                        name="name"
                                        type="text"
                                        required
                                        maxlength="100"
                                        autocomplete="name"
                                        value="{{ old('name') }}"
                                        class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                    @error('name')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label for="buyers-visit-phone" class="block text-sm font-medium text-ink">Phone</label>
                                        <input
                                            id="buyers-visit-phone"
                                            name="phone"
                                            type="tel"
                                            required
                                            maxlength="30"
                                            autocomplete="tel"
                                            value="{{ old('phone') }}"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink placeholder:text-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                        @error('phone')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="buyers-visit-email" class="block text-sm font-medium text-ink">Email (optional)</label>
                                        <input
                                            id="buyers-visit-email"
                                            name="email"
                                            type="email"
                                            maxlength="255"
                                            autocomplete="email"
                                            value="{{ old('email') }}"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                        @error('email')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label for="buyers-visit-guests" class="block text-sm font-medium text-ink">How many of you?</label>
                                        <select
                                            id="buyers-visit-guests"
                                            name="guests"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                            @for ($i = 1; $i <= 8; $i++)
                                                <option value="{{ $i }}" @selected((int) old('guests', 2) === $i)>{{ $i }} {{ $i === 1 ? 'person' : 'people' }}</option>
                                            @endfor
                                        </select>
                                    </div>

                                    <div>
                                        <label for="buyers-visit-message" class="block text-sm font-medium text-ink">Anything we should know?</label>
                                        <textarea
                                            id="buyers-visit-message"
                                            name="message"
                                            required
                                            rows="3"
                                            maxlength="2000"
                                            placeholder="e.g. We are looking for a 3-bedroom apartment."
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink placeholder:text-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >{{ old('message') }}</textarea>
                                        @error('message')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div>
                                    <input
                                        id="buyers-visit-consent"
                                        name="consent"
                                        type="checkbox"
                                        value="1"
                                        required
                                        class="h-4 w-4 accent-[#0F298F]"
                                    >
                                    <label for="buyers-visit-consent" class="ml-2 text-sm text-ink">I agree to be contacted about this enquiry.</label>
                                    @error('consent')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Honeypot: hidden from real visitors, filled in by spam bots. --}}
                                <div aria-hidden="true" class="hidden">
                                    <label for="buyers-visit-website">Leave this field empty</label>
                                    <input id="buyers-visit-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
                                </div>

                                <div>
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-2 border border-accent bg-accent px-6 py-3 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                        Request a site visit
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--tight" data-header-theme="light">
        <div class="site-container flex flex-wrap items-center gap-x-8 gap-y-3">
            <a class="link-arrow" href="{{ route('projects.index') }}">See all projects</a>
            <a class="link-arrow" href="{{ route('contact') }}">Talk to us</a>
        </div>
    </section>
    </div>
@endsection
