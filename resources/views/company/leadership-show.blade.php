@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'About Us', 'url' => url('/about-us')],
                ['label' => 'Leadership', 'url' => route('company.leadership')],
                ['label' => $person->name],
            ]" />
        </div>
    </section>

    @php
        // The message split into paragraphs, in order, so each one can
        // reveal in sequence (the about-leader-message pattern). The
        // stored text renders verbatim — no sentence is ever dropped
        // here; the data decision stays with the company.
        $messageParagraphs = [];

        if (filled($person->message)) {
            foreach (preg_split('/(?<=<\/p>)/', $person->messageHtml()) ?: [] as $chunk) {
                $chunk = trim($chunk);

                if ($chunk === '' || trim(strip_tags($chunk)) === '') {
                    continue;
                }

                $messageParagraphs[] = $chunk;
            }
        }

        $messageDocumentUrl = $person->messageDocumentUrl();
        $companyName = app(\App\Support\Settings\SettingsService::class)->companyName();
    @endphp

    <section>
        <div class="site-container py-16 md:py-24">
            {{-- ERA leadership split (the about-leader-message pattern):
                 clip-revealed portrait with desktop parallax beside
                 the person's own words, closed by a letter sign-off. --}}
            <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-5">
                    <figure class="media-frame" data-clip-reveal style="--enter-y: 24px">
                        @if ($person->photoUrl('medium') !== null)
                            <img
                                src="{{ $person->photoUrl('medium') }}"
                                alt="{{ $person->photoAltText() }}"
                                width="{{ $person->photo->width }}"
                                height="{{ $person->photo->height }}"
                                class="aspect-[4/5] w-full object-cover object-top"
                                decoding="async"
                                data-parallax="0.04"
                            >
                        @else
                            <span class="flex aspect-[4/5] items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                        @endif
                    </figure>
                </div>

                <div class="lg:col-span-7">
                    @if ($person->typeLabel() !== null)
                        <p class="u-eyebrow" data-reveal>{{ $person->typeLabel() }}</p>
                    @endif
                    <h1 data-reveal="blur" class="director-detail__name">{{ $person->displayName() }}</h1>
                    <p class="director-detail__role">{{ $person->position_title }}</p>

                    @if (filled($person->representing))
                        <p class="director-detail__representing">{{ $person->representing }}</p>
                    @endif

                    @if ($person->appointed_on !== null)
                        <dl class="director-facts">
                            <div class="director-facts__row">
                                <dt>Appointed</dt>
                                <dd>{{ $person->appointed_on->format('j F Y') }}</dd>
                            </div>
                        </dl>
                    @endif

                    @if ($messageParagraphs !== [] || $messageDocumentUrl !== null)
                        <h2 class="mt-10 font-serif text-[1.75rem] leading-tight text-ink">Message</h2>

                        @if (filled($person->quote))
                            <blockquote class="mt-5 border-l-2 border-brand-500 pl-6 font-serif text-2xl leading-snug text-ink md:text-[1.75rem]" data-reveal style="--reveal-delay: 120ms">
                                {{ $person->quote }}
                            </blockquote>
                        @endif

                        @if ($messageParagraphs !== [])
                            <div class="mt-6 space-y-5 text-lg leading-8 text-ink-soft">
                                @foreach ($messageParagraphs as $paragraph)
                                    <div data-reveal style="--reveal-delay: {{ min($loop->index, 5) * 120 }}ms">{!! $paragraph !!}</div>
                                @endforeach
                            </div>

                            <p class="mt-10" data-reveal style="--reveal-delay: 200ms">
                                <span class="block font-serif text-xl text-ink">{{ $person->name }}</span>
                                <span class="mt-1 block text-sm tracking-wide text-muted">{{ $person->position_title }}, {{ $companyName }}</span>
                            </p>
                        @endif

                        @if ($messageDocumentUrl !== null)
                            <p class="mt-8">
                                <a
                                    href="{{ $messageDocumentUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="projects-era__btn"
                                >
                                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                                    <svg class="projects-era__btn-icon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                                    <span class="projects-era__btn-label">
                                        <span>View Message PDF</span>
                                        <span aria-hidden="true">View Message PDF</span>
                                    </span>
                                </a>
                            </p>
                        @endif
                    @endif
                </div>
            </div>

            @if ($memberships->isNotEmpty() || $committees->isNotEmpty())
                <div class="director-detail__section" data-reveal>
                    <h2 class="company-section__title">Roles &amp; memberships</h2>
                    <ul class="director-detail__appointments mt-5">
                        @foreach ($memberships as $membership)
                            <li>
                                {{ $membership->name }} — {{ $person->designationForGroup($membership) }}
                            </li>
                        @endforeach
                        @foreach ($committees as $row)
                            <li>
                                <a class="link-line" href="{{ route('governance.committees.show', ['slug' => $row['committee']->slug]) }}">{{ $row['committee']->name }}</a>
                                @if (filled($row['role']))
                                    <span class="text-muted">— {{ $row['role'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- A stored "<p></p>" is not a biography: the section only
                 renders when the bio carries visible text. --}}
            @if (trim(strip_tags((string) $person->bio)) !== '')
                <div class="director-detail__section" data-reveal>
                    <h2 class="company-section__title">Biography</h2>
                    <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
                        {!! $person->bioHtml() !!}
                    </div>
                </div>
            @endif

            @if ($person->otherAppointmentsList() !== [])
                <div class="director-detail__section" data-reveal>
                    <h2 class="company-section__title">Other current appointments</h2>
                    <ul class="director-detail__appointments">
                        @foreach ($person->otherAppointmentsList() as $appointment)
                            <li>{{ $appointment }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    <section class="section section--tight">
        <div class="site-container">
            @if ($previous !== null || $next !== null)
                <nav class="director-pager" aria-label="More leaders">
                    <div class="director-pager__side">
                        @if ($previous !== null)
                            <a class="director-pager__link" href="{{ $previous->publicUrl() }}">
                                <span class="director-pager__label">Previous</span>
                                <span class="director-pager__name">{{ $previous->displayName() }}</span>
                            </a>
                        @endif
                    </div>
                    <div class="director-pager__side director-pager__side--next">
                        @if ($next !== null)
                            <a class="director-pager__link" href="{{ $next->publicUrl() }}">
                                <span class="director-pager__label">Next</span>
                                <span class="director-pager__name">{{ $next->displayName() }}</span>
                            </a>
                        @endif
                    </div>
                </nav>
            @endif
            <a class="link-arrow" href="{{ route('company.leadership') }}">Back to Leadership</a>
        </div>
    </section>
@endsection
