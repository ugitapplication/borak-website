@extends('layouts.site')

@section('content')
    @php
        $contact = $settings->contact();
        $phone = $contact['phone'];
        $email = $contact['email'];
        $address = $contact['address'];
        $primaryOffice = $settings->primaryOffice();
        $officeHours = $primaryOffice['business_hours'] ?? null;
        $social = $settings->socialLinks();
        $description = $settings->companyDescription() ?? $settings->tagline();
        $mapOffice = collect($offices)->first(fn (array $office): bool => ($office['latitude'] ?? null) !== null && ($office['longitude'] ?? null) !== null);
    @endphp

    {{-- The hero of a contact page is the number itself: a visitor who
         lands here has already decided to talk, so the fastest channel
         is the first thing on the page. --}}
    <section class="border-b border-line">
        <div class="site-container py-14 md:py-20" data-reveal>
            <p class="u-eyebrow">Contact</p>

            <div class="mt-4 grid gap-10 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-7">
                    <h1 class="font-serif text-display font-normal text-balance">Talk to us</h1>

                    @if (filled($description))
                        <p class="mt-5 max-w-xl text-lg leading-8 text-muted">{{ $description }}</p>
                    @endif
                </div>

                @if (filled($phone) || filled($email))
                    <div class="lg:col-span-5">
                        <div class="border border-line p-6 md:p-7">
                            @if (filled($phone))
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-muted uppercase">Sales hotline</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mt-2 block font-serif text-3xl text-ink transition-colors hover:text-brand-500 md:text-4xl">{{ $phone }}</a>
                            @endif

                            @if (filled($officeHours))
                                <p class="mt-3 text-sm text-muted">Open {{ $officeHours }}</p>
                            @endif

                            @if (filled($email))
                                <p class="mt-4 border-t border-line pt-4 text-[15px]">
                                    <span class="text-muted">Prefer email?</span>
                                    <a href="mailto:{{ $email }}" class="font-medium text-ink underline decoration-brand-300 underline-offset-4 transition-colors hover:text-brand-500">{{ $email }}</a>
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Intent routing: three doors into the same form. A click sets the
         form's purpose and scrolls to it, so the visitor's reason for
         writing is never lost between the card and the submission. --}}
    <section class="site-container py-10 md:py-14" aria-label="What would you like to do?">
        <div class="grid gap-4 md:grid-cols-3">
            <button type="button" data-purpose-card="enquire" class="group border border-line p-6 text-left transition-colors hover:border-brand-400 hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="font-serif text-2xl text-ink">Buy a home</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">Prices, availability and payment plans for any of our projects.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Start an enquiry →</span>
            </button>

            <button type="button" data-purpose-card="site_visit" class="group border border-line p-6 text-left transition-colors hover:border-brand-400 hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="font-serif text-2xl text-ink">Book a site visit</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">See a project in person, at a time that suits you.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Book a visit →</span>
            </button>

            <button type="button" data-purpose-card="landowner" class="group border border-line p-6 text-left transition-colors hover:border-brand-400 hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="font-serif text-2xl text-ink">Own land?</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">Talk to our joint venture team about developing your land.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Talk to the team →</span>
            </button>
        </div>
    </section>

    {{-- The hub: every direct channel on the left, the form as a white
         card on the right — the same language as the homepage's enquiry
         section, completed with the channels a contact page must carry. --}}
    <section id="enquire" class="bg-surface-dark text-on-dark">
        <div class="site-container py-14 md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <p class="u-eyebrow u-eyebrow--on-dark">Send an enquiry</p>
                    <h2 class="mt-4 font-serif text-4xl leading-tight font-normal text-balance md:text-5xl">Tell us what you are looking for</h2>
                    <p class="mt-4 max-w-md text-base leading-7 text-on-dark-muted">
                        Fill in the form and the sales team will contact you shortly — or reach us directly:
                    </p>

                    <ul class="mt-10 space-y-7">
                        @if (filled($phone))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Call the sales team</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mt-1.5 block text-xl font-medium underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $phone }}</a>
                                @if (filled($officeHours))
                                    <p class="mt-1 text-sm text-on-dark-muted">Open {{ $officeHours }}</p>
                                @endif
                            </li>
                        @endif

                        @if (filled($whatsappUrl))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">WhatsApp</p>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-1.5 block text-xl font-medium underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['whatsapp'] }}</a>
                                <p class="mt-1 text-sm text-on-dark-muted">Message us any time; we reply during office hours.</p>
                            </li>
                        @endif

                        @if (filled($email))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Email</p>
                                <a href="mailto:{{ $email }}" class="mt-1.5 block text-xl font-medium underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $email }}</a>
                            </li>
                        @endif

                        @if (filled($address))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Head office</p>
                                <address class="mt-1.5 text-base leading-7 text-on-dark/85 not-italic">{{ $address }}</address>
                            </li>
                        @endif
                    </ul>

                    @if ($social !== [])
                        <div class="mt-10 border-t border-white/15 pt-6">
                            <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Follow us</p>
                            <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                                @foreach ($social as $link)
                                    <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="text-[15px] font-medium underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-7">
                    <div class="bg-surface p-6 text-ink md:p-9">
                        <h3 class="font-serif text-2xl font-normal md:text-3xl">Send an enquiry</h3>
                        @include('enquiries.form', ['bare' => true, 'enquiryProject' => null, 'sourcePage' => '/contact', 'selectedPurpose' => $selectedPurpose ?? 'enquire'])
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Offices and the map: the same structured settings the admin
         manages, with the primary located office on a live map. --}}
    @if ($offices !== [])
        <section class="site-container py-14 md:py-20" aria-labelledby="offices-heading">
            <p class="u-eyebrow">Offices</p>
            <h2 id="offices-heading" class="mt-3 font-serif text-4xl font-normal text-balance md:text-5xl">Visit us</h2>

            <div class="mt-10 grid gap-10 lg:grid-cols-12">
                <div class="grid content-start gap-4 lg:col-span-5 {{ count($offices) > 1 ? 'sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2' : '' }}">
                    @foreach ($offices as $office)
                        <article class="border border-line p-6">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold tracking-[0.18em] uppercase">
                                <span class="border border-line px-2 py-0.5 text-muted">{{ $office['type_label'] }}</span>
                                @if ($office['is_primary'])
                                    <span class="text-brand-500">Primary office</span>
                                @endif
                            </div>

                            <h3 class="mt-3 font-serif text-xl text-ink">{{ $office['name'] }}</h3>

                            <ul class="mt-3 space-y-2 text-[15px] leading-6 text-muted">
                                @if (filled($office['address']))
                                    <li><address class="not-italic">{{ $office['address'] }}</address></li>
                                @endif
                                @if (filled($office['phone']))
                                    <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $office['phone']) }}" class="text-ink underline decoration-brand-300 underline-offset-4 transition-colors hover:text-brand-500">{{ $office['phone'] }}</a></li>
                                @endif
                                @if (filled($office['email']))
                                    <li><a href="mailto:{{ $office['email'] }}" class="text-ink underline decoration-brand-300 underline-offset-4 transition-colors hover:text-brand-500">{{ $office['email'] }}</a></li>
                                @endif
                                @if (filled($office['business_hours']))
                                    <li>{{ $office['business_hours'] }}</li>
                                @endif
                            </ul>
                        </article>
                    @endforeach
                </div>

                @if ($mapOffice !== null)
                    <div class="lg:col-span-7">
                        <div class="media-frame h-full min-h-[320px]">
                            <iframe
                                title="Map — {{ $mapOffice['name'] }}"
                                src="https://www.google.com/maps?q={{ $mapOffice['latitude'] }},{{ $mapOffice['longitude'] }}&z=15&output=embed"
                                class="h-full min-h-[320px] w-full"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                            ></iframe>
                        </div>
                        <p class="mt-4">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $mapOffice['latitude'] }},{{ $mapOffice['longitude'] }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-500 underline decoration-brand-300 underline-offset-4 transition-colors hover:text-ink">Get directions →</a>
                        </p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- The questions visitors actually arrive with. Answers describe
         the enquiry process itself and facts from the settings; the
         matching FAQPage schema is emitted with the page's SEO data. --}}
    @if ($faqs !== [])
        <section class="border-t border-line bg-surface-subtle" aria-labelledby="contact-faq-heading">
            <div class="site-container grid gap-10 py-14 md:py-20 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <p class="u-eyebrow">Questions</p>
                    <h2 id="contact-faq-heading" class="mt-3 font-serif text-4xl font-normal text-balance md:text-5xl">Before you ask</h2>
                </div>

                <div class="lg:col-span-8">
                    @foreach ($faqs as $faq)
                        <details class="group border-t border-line py-5 first:border-t-0 first:pt-0">
                            <summary class="cursor-pointer text-lg font-semibold text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $faq['question'] }}</summary>
                            <p class="mt-2 max-w-2xl text-[15px] leading-7 text-muted">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (blank($phone) && blank($email) && blank($address) && $offices === [])
        <section class="site-container py-14">
            <p class="text-sm text-muted">Contact details will appear here once they are configured.</p>
        </section>
    @endif

    {{-- On a phone the channels stay one tap away however far the
         visitor scrolls: call, WhatsApp, and the form. --}}
    @if (filled($phone) || filled($whatsappUrl))
        <div class="h-14 lg:hidden" aria-hidden="true"></div>
        <nav aria-label="Quick contact" class="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-surface-dark text-on-dark lg:hidden" style="padding-bottom: env(safe-area-inset-bottom)">
            <div class="grid {{ filled($phone) && filled($whatsappUrl) ? 'grid-cols-3' : 'grid-cols-2' }}">
                @if (filled($phone))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="py-3.5 text-center text-[11px] font-semibold tracking-[0.18em] uppercase transition-colors hover:bg-white/10">Call</a>
                @endif
                @if (filled($whatsappUrl))
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="border-l border-white/10 py-3.5 text-center text-[11px] font-semibold tracking-[0.18em] uppercase transition-colors hover:bg-white/10">WhatsApp</a>
                @endif
                <a href="#enquire" class="border-l border-white/10 py-3.5 text-center text-[11px] font-semibold tracking-[0.18em] text-brand-300 uppercase transition-colors hover:bg-white/10">Enquire</a>
            </div>
        </nav>
    @endif

    <script>
        document.querySelectorAll('[data-purpose-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                var select = document.getElementById('enquiry-purpose');
                if (select) {
                    select.value = card.getAttribute('data-purpose-card');
                }
                var target = document.getElementById('enquire');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
@endsection
