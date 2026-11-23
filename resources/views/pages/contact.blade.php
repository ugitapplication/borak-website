@extends('layouts.site')

@section('content')
    @php
        $contact = $settings->contact();
        $social = $settings->socialLinks();
        $tagline = $settings->tagline();
        $description = $settings->companyDescription();
    @endphp

    <div class="container">
        <article class="page">
            <header class="page__header">
                <h1>Contact</h1>

                @if (filled($tagline))
                    <p class="page__excerpt">{{ $tagline }}</p>
                @endif
            </header>

            @if (filled($description))
                <div class="page__content">
                    <p>{{ $description }}</p>
                </div>
            @endif

            @if (filled($contact['phone']) || filled($contact['email']) || filled($contact['address']) || filled($settings->generalContact()))
                <section aria-labelledby="general-contact-heading" class="mt-10 border-t border-line pt-8">
                    <h2 id="general-contact-heading" class="text-lg font-semibold">General contact</h2>

                    <ul class="mt-4 space-y-2 text-sm text-muted">
                        @if (filled($contact['phone']))
                            <li>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="transition-colors hover:text-accent">
                                    {{ $contact['phone'] }}
                                </a>
                            </li>
                        @endif

                        @if (filled($contact['email']))
                            <li>
                                <a href="mailto:{{ $contact['email'] }}" class="transition-colors hover:text-accent">
                                    {{ $contact['email'] }}
                                </a>
                            </li>
                        @endif

                        @if (filled($contact['address']))
                            <li>
                                <address class="not-italic">{{ $contact['address'] }}</address>
                            </li>
                        @endif
                    </ul>

                    @if (filled($settings->generalContact()))
                        <p class="mt-4 max-w-2xl text-sm leading-6 text-muted">{{ $settings->generalContact() }}</p>
                    @endif
                </section>
            @endif

            @if ($offices !== [])
                <section aria-labelledby="offices-heading" class="mt-10 border-t border-line pt-8">
                    <h2 id="offices-heading" class="text-lg font-semibold">Offices</h2>

                    <div class="mt-6 grid gap-6 sm:grid-cols-2">
                        @foreach ($offices as $office)
                            <article
                                class="border border-line bg-surface-subtle p-5"
                                @if ($office['latitude'] !== null) data-latitude="{{ $office['latitude'] }}" @endif
                                @if ($office['longitude'] !== null) data-longitude="{{ $office['longitude'] }}" @endif
                            >
                                <p class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                    <span class="border border-line px-2 py-0.5">{{ $office['type_label'] }}</span>
                                    @if ($office['is_primary'])
                                        <span class="font-medium text-accent">Primary office</span>
                                    @endif
                                </p>

                                <h3 class="mt-2 text-base font-semibold">{{ $office['name'] }}</h3>

                                <ul class="mt-3 space-y-1 text-sm text-muted">
                                    @if (filled($office['address']))
                                        <li>
                                            <address class="not-italic">{{ $office['address'] }}</address>
                                        </li>
                                    @endif

                                    @if (filled($office['phone']))
                                        <li>
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $office['phone']) }}" class="transition-colors hover:text-accent">
                                                {{ $office['phone'] }}
                                            </a>
                                        </li>
                                    @endif

                                    @if (filled($office['email']))
                                        <li>
                                            <a href="mailto:{{ $office['email'] }}" class="transition-colors hover:text-accent">
                                                {{ $office['email'] }}
                                            </a>
                                        </li>
                                    @endif

                                    @if (filled($office['business_hours']))
                                        <li>{{ $office['business_hours'] }}</li>
                                    @endif
                                </ul>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($social !== [])
                <section aria-labelledby="social-heading" class="mt-10 border-t border-line pt-8">
                    <h2 id="social-heading" class="text-lg font-semibold">Follow us</h2>

                    <ul class="mt-4 flex flex-wrap gap-4 text-sm">
                        @foreach ($social as $link)
                            <li>
                                <a
                                    href="{{ $link['url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-ink transition-colors hover:text-accent"
                                >
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (blank($contact['phone']) && blank($contact['email']) && blank($contact['address']) && $offices === [] && $social === [])
                <p class="mt-10 border-t border-line pt-8 text-sm text-muted">
                    Contact details will appear here once they are configured.
                </p>
            @endif

            @include('enquiries.form', ['enquiryProject' => $enquiryProject ?? null, 'sourcePage' => '/contact', 'selectedPurpose' => $selectedPurpose ?? 'enquire'])
        </article>
    </div>
@endsection
