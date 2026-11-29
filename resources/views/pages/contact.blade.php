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
        $companyDescription = $settings->companyDescription();

        // The offices section never waits on perfect data: with no
        // office records it presents the registered head office from
        // the settings, and the map finds the office by coordinates
        // when it has them and by address when it does not.
        $displayOffices = $offices;

        if ($displayOffices === [] && filled($address)) {
            $displayOffices = [[
                'name' => 'Head Office',
                'type_label' => 'Head office',
                'is_primary' => true,
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
                'business_hours' => $officeHours,
                'latitude' => null,
                'longitude' => null,
            ]];
        }

        $mapOffice = collect($offices)->first(fn (array $office): bool => ($office['latitude'] ?? null) !== null && ($office['longitude'] ?? null) !== null);
        $mapQuery = $mapOffice !== null
            ? $mapOffice['latitude'].','.$mapOffice['longitude']
            : (filled($primaryOffice['address'] ?? $address) ? urlencode((string) ($primaryOffice['address'] ?? $address)) : null);
    @endphp

    {{-- A dedicated hero, like every other main page: the brand
         photograph under a dark gradient, the way in (breadcrumbs),
         the headline — and the hotline, because a visitor who lands
         here has already decided to talk. --}}
    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if ($heroImage !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark via-surface-dark/85 to-surface-dark/45"></div>
                <div class="absolute inset-0 bg-surface-dark/25"></div>
            </div>
        @endif

        <div class="site-container relative">
            {{-- With the photograph the header overlays the hero, so
                 the content clears the fixed header; without it the
                 solid sticky header takes that space itself. --}}
            <div class="max-w-3xl {{ $heroImage !== null ? 'pt-32 pb-14 md:pt-40 md:pb-24' : 'py-14 md:py-24' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[['label' => 'Home', 'url' => url('/')], ['label' => 'Contact']]" />

                <h1 class="mt-7 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl lg:text-7xl">Talk to us</h1>

                @if (filled($companyDescription))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $companyDescription }}</p>
                @endif

                @if (filled($phone) || filled($whatsappUrl) || filled($email))
                    <div class="mt-10 border-t border-white/15 pt-8">
                        @if (filled($phone))
                            <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Sales hotline</p>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mt-2 block font-serif text-4xl transition-colors hover:text-brand-300 md:text-5xl">{{ $phone }}</a>

                            @if (filled($officeHours))
                                <p class="mt-2.5 text-sm text-on-dark-muted">Open {{ $officeHours }}</p>
                            @endif
                        @endif

                        <div class="mt-7 flex flex-wrap gap-3">
                            @if (filled($phone))
                                <x-ui.button :href="'tel:'.preg_replace('/[^0-9+]/', '', $phone)" variant="light" size="lg">
                                    Call now
                                </x-ui.button>
                            @endif

                            @if (filled($whatsappUrl))
                                <x-ui.button :href="$whatsappUrl" variant="outline-light" size="lg">
                                    WhatsApp us
                                </x-ui.button>
                            @endif

                            @if (filled($email) && blank($phone))
                                <x-ui.button :href="'mailto:'.$email" variant="light" size="lg">
                                    Email us
                                </x-ui.button>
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
                            <ul class="mt-4 flex flex-wrap gap-2.5">
                                @foreach ($social as $link)
                                    {{-- The variant names the surface, not the glyph: "dark" is a dark surface, which draws the white glyph the menu overlay uses. --}}
                                    <li><x-site.social-icon :label="$link['label']" :url="$link['url']" variant="dark" /></li>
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
         manages, with the head office on a live map — by coordinates
         when an office carries them, by its address when it does not. --}}
    @if ($displayOffices !== [])
        <section class="site-container py-14 md:py-20" aria-labelledby="offices-heading">
            <p class="u-eyebrow">Offices</p>
            <h2 id="offices-heading" class="mt-3 font-serif text-4xl font-normal text-balance md:text-5xl">Visit us</h2>

            <div class="mt-10 grid gap-10 lg:grid-cols-12">
                <div class="grid content-start gap-4 lg:col-span-5 {{ count($displayOffices) > 1 ? 'sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2' : '' }}">
                    @foreach ($displayOffices as $office)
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

                @if (filled($mapQuery))
                    <div class="lg:col-span-7">
                        <div class="media-frame h-full min-h-[320px]">
                            <iframe
                                title="Map — {{ $mapOffice['name'] ?? 'Head Office' }}"
                                src="https://www.google.com/maps?q={{ $mapQuery }}&z=15&output=embed"
                                class="h-full min-h-[320px] w-full"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                            ></iframe>
                        </div>
                        <p class="mt-4">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $mapQuery }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-500 underline decoration-brand-300 underline-offset-4 transition-colors hover:text-ink">Get directions →</a>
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

    @if (blank($phone) && blank($email) && blank($address) && $displayOffices === [])
        <section class="site-container py-14">
            <p class="text-sm text-muted">Contact details will appear here once they are configured.</p>
        </section>
    @endif

    {{-- The channels stay one tap away however far the visitor
         scrolls: a small floating rail at the screen's edge — call,
         WhatsApp and the form — instead of a bar eating the page's
         bottom. Each button names itself on hover and to assistive
         technology; the icons are the site's outline style. --}}
    @if (filled($phone) || filled($whatsappUrl))
        <div class="fixed right-4 bottom-20 z-30 flex flex-col gap-2.5 lg:right-6 lg:bottom-8" role="navigation" aria-label="Quick contact">
            @if (filled($phone))
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="group relative grid size-11 place-items-center rounded-full bg-brand-500 text-white shadow-lg ring-1 ring-black/10 transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Call us">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                    <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">Call us</span>
                </a>
            @endif

            @if (filled($whatsappUrl))
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="group relative grid size-11 place-items-center rounded-full bg-[#25d366] text-white shadow-lg ring-1 ring-black/10 transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Chat on WhatsApp">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
                    <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">WhatsApp</span>
                </a>
            @endif

            <a href="#enquire" class="group relative grid size-11 place-items-center rounded-full bg-surface-dark text-on-dark shadow-lg ring-1 ring-white/20 transition-colors hover:bg-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Send an enquiry">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">Send an enquiry</span>
            </a>
        </div>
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
