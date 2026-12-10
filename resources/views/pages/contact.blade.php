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

    {{-- ERA rebuild: the same sections in the same order, in the ERA
         design language — Gloock display type, numbered cards, calm
         editorial motion (mask-rise headlines, decode-gated photo,
         desktop parallax). No pinned hero, no Day/Night. Every channel
         still comes from the settings; nothing is invented here. --}}
    <div class="contact-era">
    {{-- A dedicated hero, like every other main page: the brand
         photograph under a dark gradient, the way in (breadcrumbs),
         the headline — and the hotline, because a visitor who lands
         here has already decided to talk. --}}
    <section class="contact-era__hero grain relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
        @if ($heroImage !== null)
            <div class="absolute inset-0" aria-hidden="true" data-parallax="0.08">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover"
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

                <p class="contact-era__eyebrow u-eyebrow u-eyebrow--on-dark">Contact</p>

                {{-- The headline stays one contiguous run (data-reveal
                     blur, not word masks) so it remains findable and
                     assertable — the About page follows the same rule
                     for its section headings. --}}
                <h1 data-reveal="blur" class="contact-era__hero-title mt-5 font-normal text-balance">Talk to us</h1>

                @if (filled($companyDescription))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $companyDescription }}</p>
                @endif

                @if (filled($phone) || filled($whatsappUrl) || filled($email))
                    <div class="mt-10 border-t border-white/15 pt-8">
                        @if (filled($phone))
                            <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Sales hotline</p>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="contact-era__hotline mt-2 block transition-colors hover:text-brand-300">{{ $phone }}</a>

                            @if (filled($officeHours))
                                <p class="mt-2.5 text-sm text-on-dark-muted">Open {{ $officeHours }}</p>
                            @endif
                        @endif

                        <div class="mt-7 flex flex-wrap gap-3">
                            @if (filled($phone))
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="contact-era__btn contact-era__btn--solid-light">
                                    <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                    <span class="contact-era__btn-label">
                                        <span>Call now</span>
                                        <span aria-hidden="true">Call now</span>
                                    </span>
                                </a>
                            @endif

                            @if (filled($whatsappUrl))
                                <a href="{{ $whatsappUrl }}" class="contact-era__btn contact-era__btn--light">
                                    <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                    <span class="contact-era__btn-label">
                                        <span>WhatsApp us</span>
                                        <span aria-hidden="true">WhatsApp us</span>
                                    </span>
                                </a>
                            @endif

                            @if (filled($email))
                                <a href="mailto:{{ $email }}" class="contact-era__btn contact-era__btn--solid-light">
                                    <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                    <span class="contact-era__btn-label">
                                        <span>Email us</span>
                                        <span aria-hidden="true">Email us</span>
                                    </span>
                                </a>
                            @endif

                            <button type="button" data-book-call-open class="contact-era__btn contact-era__btn--light">
                                <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                <span class="contact-era__btn-label">
                                    <span>Book a call →</span>
                                    <span aria-hidden="true">Book a call →</span>
                                </span>
                            </button>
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
            <button type="button" data-purpose-card="enquire" class="contact-era__intent group border border-line p-6 text-left transition-colors hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="contact-era__intent-num" aria-hidden="true">01</span>
                <span class="contact-era__intent-title mt-4 block">Buy a home</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">Prices, availability and payment plans for any of our projects.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Start an enquiry →</span>
            </button>

            <button type="button" data-purpose-card="site_visit" class="contact-era__intent group border border-line p-6 text-left transition-colors hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="contact-era__intent-num" aria-hidden="true">02</span>
                <span class="contact-era__intent-title mt-4 block">Book a site visit</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">See a project in person, at a time that suits you.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Book a visit →</span>
            </button>

            <button type="button" data-purpose-card="landowner" class="contact-era__intent group border border-line p-6 text-left transition-colors hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:p-7">
                <span class="contact-era__intent-num" aria-hidden="true">03</span>
                <span class="contact-era__intent-title mt-4 block">Own land?</span>
                <span class="mt-2 block text-[15px] leading-6 text-muted">Talk to our joint venture team about developing your land.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-500">Talk to the team →</span>
            </button>
        </div>
    </section>

    {{-- The hub: every direct channel on the left, the form as a cream
         card on the right — the same language as the homepage's enquiry
         section, completed with the channels a contact page must carry. --}}
    <section id="enquire" class="bg-era-navy-deep text-on-dark">
        <div class="site-container py-14 md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <p class="u-eyebrow u-eyebrow--on-dark">Send an enquiry</p>
                    <h2 data-reveal="blur" class="contact-era__section-title mt-4 font-normal text-balance">Tell us what you are looking for</h2>
                    <p class="mt-4 max-w-md text-base leading-7 text-on-dark-muted">
                        Fill in the form and the sales team will contact you shortly — or reach us directly:
                    </p>

                    <ul class="mt-10 space-y-7">
                        @if (filled($phone))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Call the sales team</p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="contact-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $phone }}</a>
                                @if (filled($officeHours))
                                    <p class="mt-1 text-sm text-on-dark-muted">Open {{ $officeHours }}</p>
                                @endif
                            </li>
                        @endif

                        @if (filled($whatsappUrl))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">WhatsApp</p>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="contact-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $contact['whatsapp'] }}</a>
                                <p class="mt-1 text-sm text-on-dark-muted">Message us any time; we reply during office hours.</p>
                            </li>
                        @endif

                        @if (filled($email))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Email</p>
                                <a href="mailto:{{ $email }}" class="contact-era__channel mt-1.5 block underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $email }}</a>
                            </li>
                        @endif

                        @if (filled($address))
                            <li>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Head office</p>
                                <address class="mt-1.5 text-base leading-7 text-on-dark/85 not-italic">{{ $address }}</address>
                            </li>
                        @endif
                    </ul>

                    <p class="mt-10 border-t border-white/15 pt-6 text-sm text-on-dark-muted">
                        Prefer to talk now?
                        <button type="button" data-book-call-open class="group font-semibold text-on-dark"><span class="roll"><span class="roll__t underline decoration-white/30 underline-offset-4 group-hover:decoration-white">Book a call →</span><span class="roll__t roll__t--2 underline decoration-white/30 underline-offset-4 group-hover:decoration-white" aria-hidden="true">Book a call →</span></span></button>
                    </p>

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
                    <div class="contact-era__form-card p-6 md:p-9">
                        <h3 class="contact-era__form-title font-normal">Send an enquiry</h3>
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
            <h2 data-reveal="blur" id="offices-heading" class="contact-era__section-title mt-3 font-normal text-balance">Visit us</h2>

            <div class="mt-10 grid gap-10 lg:grid-cols-12">
                <div class="grid content-start gap-4 lg:col-span-5 {{ count($displayOffices) > 1 ? 'sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2' : '' }}">
                    @foreach ($displayOffices as $index => $office)
                        <article class="contact-era__office border border-line p-6">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold tracking-[0.18em] uppercase">
                                <span class="contact-era__office-num" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="border border-line px-2 py-0.5 text-muted">{{ $office['type_label'] }}</span>
                                @if ($office['is_primary'])
                                    <span class="text-brand-500">Primary office</span>
                                @endif
                            </div>

                            <h3 class="contact-era__office-name mt-3 font-normal">{{ $office['name'] }}</h3>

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
                        <div class="contact-era__map media-frame h-full min-h-[320px]">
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
        <section class="contact-era__faq border-t border-line bg-surface-subtle" aria-labelledby="contact-faq-heading">
            <div class="site-container grid gap-10 py-14 md:py-20 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <p class="u-eyebrow">Questions</p>
                    <h2 data-reveal="blur" id="contact-faq-heading" class="contact-era__section-title mt-3 font-normal text-balance">Before you ask</h2>
                </div>

                <div class="lg:col-span-8">
                    @foreach ($faqs as $faq)
                        <details class="contact-era__faq-item group border-t border-line py-5 first:border-t-0 first:pt-0">
                            <summary class="contact-era__faq-question cursor-pointer font-semibold text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $faq['question'] }}</summary>
                            {{-- Answers are admin-entered rich text, sanitized
                                 in ContactFaqs before they reach this view, so
                                 they render as HTML. A div (not a p) holds
                                 them because rich text arrives wrapped in its
                                 own paragraphs. --}}
                            <div class="contact-era__faq-answer mt-2 max-w-2xl text-[15px] leading-7 text-muted [&_p]:mb-3 [&_p:last-child]:mb-0">{!! $faq['answer'] !!}</div>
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

    @if (filled($phone) || filled($whatsappUrl))
        <x-site.quick-contact
            :phone-href="filled($phone) ? preg_replace('/[^0-9+]/', '', $phone) : null"
            :whatsapp-url="$whatsappUrl"
        />
    @endif
    </div>

    <script>
        document.querySelectorAll('[data-purpose-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                var select = document.getElementById('enquiry-purpose');
                if (select) {
                    select.value = card.getAttribute('data-purpose-card');
                }
                var target = document.getElementById('enquire');
                if (target) {
                    // Scroll through Lenis when it is active so the native
                    // smooth scroll does not fight its scroll loop; the
                    // -80 offset clears the header (today the form lands
                    // under it). Native smooth scroll is the fallback.
                    if (window.__lenis) {
                        window.__lenis.scrollTo(target, { offset: -80, duration: 1.2 });
                    } else {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
    </script>
@endsection
