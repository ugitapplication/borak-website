@extends('layouts.site')

@php
    use App\Models\Media;

    // Word-masked headline (the shared data-word-reveal system, as on
    // the homepage hero): "Your land," on its own line, the rest below.
    $headingFirst = ['Your', 'land,'];
    $headingRest = ['in', 'trusted', 'hands.'];
@endphp

@section('content')
    {{-- ERA restyle: the same sections in the same order, in the ERA
         design language — Gloock display type, numbered rows, calm
         editorial motion, cream form card, FAQ plus/cross indicator.
         Copy, form behaviour and hero-photo logic are unchanged. --}}
    <div class="landowners-era">
    {{-- Photographic hero: open land under the dark gradient, breadcrumbs,
         the statement, and the way in — the enquiry form below. The
         photograph is the Media Library record "Landowners — Hero" when
         one exists, otherwise the bundled land photograph. --}}
    <section class="landowners-era__hero relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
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
                    class="hero-photo h-full w-full object-cover object-[60%_50%]"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @else
            <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <img
                    src="{{ asset('images/landowners-hero.jpg') }}"
                    alt=""
                    width="2400"
                    height="1350"
                    loading="eager"
                    fetchpriority="high"
                    decoding="async"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover object-[60%_50%]"
                >
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl pt-32 pb-14 md:pt-40 md:pb-20" data-hero-content>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[['label' => 'Home', 'url' => url('/')], ['label' => 'Landowners']]" />

                <p class="kicker kicker--on-dark mt-7">For Landowners</p>
                <h1 class="landowners-era__hero-title mt-3 font-normal text-balance" data-word-reveal><span class="block">@foreach ($headingFirst as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 340 + $loop->index * 70 }}ms">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span> <span class="block">@foreach ($headingRest as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 480 + $loop->index * 70 }}ms }}">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span></h1>

                <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">Deciding what to do with your land is one of the most important decisions of your life. A joint venture with Borak turns it into homes people want to live in — planned, approved, built and handed over by one team, with your share written down before anything begins.</p>

                <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4">
                    <a href="#enquire" class="cta-era__btn">
                        <span class="cta-era__btn-fill" aria-hidden="true"></span>
                        <span class="cta-era__btn-label">
                            <span>Start the conversation</span>
                            <span aria-hidden="true">Start the conversation</span>
                        </span>
                    </a>
                    <a href="{{ route('projects.index') }}" class="link-line text-[15px] font-medium text-on-dark">See what we have built</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Why Borak: Concord's trust pitch, rewritten for Borak with
         nothing invented — a record you can visit, one team end to
         end, your share in writing, and a standard that does not move. --}}
    <section class="section" aria-labelledby="why-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Why Borak</p>
                    <h2 id="why-heading" class="landowners-era__section-title">A partner, not a promise</h2>
                </div>
                <p class="company-section__intro">What to do with your land is one of the most important decisions of your life — and the choice of developer is the most important part of it.</p>
            </div>

            <ol class="mt-2">
                @foreach ($trustItems as $item)
                    <li class="landowners-era__trust-row flex gap-5 border-t border-line py-6 first:border-t-0 first:pt-0 md:gap-8" style="--reveal-delay: {{ $loop->index * 60 }}ms" data-reveal>
                        <span class="landowners-era__num text-brand-600">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="landowners-era__item-title">{{ $item['title'] }}</h3>
                            <p class="mt-2 max-w-2xl leading-relaxed text-ink-soft">{{ $item['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- How it works: four steps, no surprises — share the details, a
         free feasibility study, a written proposal, then build and
         handover. --}}
    <section class="section section--subtle" aria-labelledby="steps-heading" data-header-theme="light">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">How it works</p>
                    <h2 id="steps-heading" class="landowners-era__section-title">Four steps, no surprises</h2>
                </div>
                <p class="company-section__intro">From the first conversation to the day your share is handed over, you always know what happens next — and what it costs you. Nothing.</p>
            </div>

            <ol class="mt-10 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                @foreach ($steps as $step)
                    <li class="landowners-era__step" style="--reveal-delay: {{ $loop->index * 80 }}ms" data-reveal>
                        <p class="landowners-era__step-num text-brand-600">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</p>
                        <h3 class="landowners-era__item-title mt-4">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-7 text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- The enquiry: every direct channel on the left, the landowner
         form as a cream card on the right — the same language as the
         contact page's hub. Submissions land in the Enquiries inbox
         with purpose "landowner". --}}
    <section id="enquire" class="bg-era-navy-deep text-on-dark" aria-labelledby="enquire-heading" data-header-theme="dark">
        <div class="site-container py-14 md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <p class="u-eyebrow u-eyebrow--on-dark">Start the conversation</p>
                    <h2 data-reveal="blur" id="enquire-heading" class="landowners-era__section-title landowners-era__section-title--on-dark mt-4">Tell us about your land</h2>
                    <p class="mt-4 max-w-md text-base leading-7 text-on-dark-muted">
                        Fill in the form and the landowner team will contact you to discuss what your plot can become — or reach us directly:
                    </p>

                    <ul class="mt-10 space-y-7">
                        @if (filled($contact['phone'] ?? null))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Call the landowner team</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="landowners-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['phone'] }}</a>
                            </li>
                        @endif

                        @if (filled($whatsappUrl))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">WhatsApp</p>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="landowners-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['whatsapp'] ?? 'WhatsApp us' }}</a>
                                <p class="mt-1 text-sm text-on-dark-muted">Message us any time; we reply during office hours.</p>
                            </li>
                        @endif

                        @if (filled($contact['email'] ?? null))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Email</p>
                                <a href="mailto:{{ $contact['email'] }}" class="landowners-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['email'] }}</a>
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
                    <div class="landowners-era__form-card p-6 text-ink md:p-9">
                        <h3 class="landowners-era__form-title font-normal">Landowner enquiry</h3>

                        @if (session('enquiry_sent'))
                            <p class="mt-6 border border-accent bg-surface-subtle px-5 py-4 text-sm font-medium text-ink" role="status">
                                Thank you — your enquiry has been received. The landowner team will contact you shortly.
                            </p>
                        @else
                            <form method="POST" action="{{ route('enquiries.store') }}" class="mt-6 grid gap-5">
                                @csrf

                                <input type="hidden" name="purpose" value="landowner">
                                <input type="hidden" name="source_page" value="/landowners">

                                <div>
                                    <label for="landowner-name" class="block text-sm font-medium text-ink">Your name</label>
                                    <input
                                        id="landowner-name"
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
                                        <label for="landowner-phone" class="block text-sm font-medium text-ink">Phone</label>
                                        <input
                                            id="landowner-phone"
                                            name="phone"
                                            type="tel"
                                            required
                                            maxlength="30"
                                            autocomplete="tel"
                                            value="{{ old('phone') }}"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                        @error('phone')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="landowner-email" class="block text-sm font-medium text-ink">Email (optional)</label>
                                        <input
                                            id="landowner-email"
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
                                        <label for="landowner-location" class="block text-sm font-medium text-ink">Land location</label>
                                        <input
                                            id="landowner-location"
                                            name="land_location"
                                            type="text"
                                            required
                                            maxlength="255"
                                            placeholder="Area — e.g. Bashundhara R/A, Dhaka"
                                            value="{{ old('land_location') }}"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink placeholder:text-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                        @error('land_location')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="landowner-plot-size" class="block text-sm font-medium text-ink">Plot size (katha)</label>
                                        <input
                                            id="landowner-plot-size"
                                            name="plot_size_katha"
                                            type="number"
                                            required
                                            min="0"
                                            step="any"
                                            inputmode="decimal"
                                            value="{{ old('plot_size_katha') }}"
                                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                        >
                                        @error('plot_size_katha')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div>
                                    <label for="landowner-message" class="block text-sm font-medium text-ink">Anything else we should know?</label>
                                    <textarea
                                        id="landowner-message"
                                        name="message"
                                        required
                                        rows="4"
                                        maxlength="2000"
                                        class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >{{ old('message') }}</textarea>
                                    @error('message')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <input
                                        id="landowner-consent"
                                        name="consent"
                                        type="checkbox"
                                        value="1"
                                        required
                                        class="h-4 w-4 accent-[#0F298F]"
                                    >
                                    <label for="landowner-consent" class="ml-2 text-sm text-ink">I agree to be contacted about this enquiry.</label>
                                    @error('consent')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Honeypot: hidden from real visitors, filled in by spam bots. --}}
                                <div aria-hidden="true" class="hidden">
                                    <label for="landowner-website">Leave this field empty</label>
                                    <input id="landowner-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
                                </div>

                                <div>
                                    <button type="submit" class="contact-era__btn">
                                        <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                        <span class="contact-era__btn-label">
                                            <span>Send enquiry</span>
                                            <span aria-hidden="true">Send enquiry</span>
                                        </span>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- The questions every landowner asks before saying yes — answered
         honestly, before they have to ask. --}}
    <section class="border-t border-line bg-surface-subtle" aria-labelledby="landowner-faq-heading" data-header-theme="light">
        <div class="site-container grid gap-10 py-14 md:py-20 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="u-eyebrow">Questions</p>
                <h2 data-reveal="blur" id="landowner-faq-heading" class="landowners-era__section-title">Before you say yes</h2>
            </div>

            <div class="lg:col-span-8">
                @foreach ($faqs as $faq)
                    <details class="landowners-era__faq-item group border-t border-line py-5 first:border-t-0 first:pt-0">
                        <summary class="landowners-era__faq-question cursor-pointer text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $faq['question'] }}</summary>
                        <div class="landowners-era__faq-answer">
                            <div class="landowners-era__faq-answer-inner">
                                <p class="mt-2 max-w-2xl text-[15px] leading-7 text-muted">{{ $faq['answer'] }}</p>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--tight" data-header-theme="light">
        <div class="site-container flex flex-wrap items-center gap-x-8 gap-y-3">
            <a class="link-arrow" href="{{ route('projects.index') }}">See what we have built</a>
            <a class="link-arrow" href="{{ route('contact') }}">Talk to us</a>
        </div>
    </section>
    </div>
@endsection
