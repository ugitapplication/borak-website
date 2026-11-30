@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'About Us', 'url' => url('/about-us')],
                ['label' => 'Board of Directors', 'url' => route('company.leadership')],
                ['label' => $person->name],
            ]" />
        </div>
    </section>

    <section class="section">
        <div class="site-container" data-reveal>
            <div class="director-detail">
                <div class="director-detail__media">
                    <div class="aspect-[4/5] overflow-hidden bg-surface-subtle">
                        @if ($person->photoUrl('medium') !== null)
                            <img
                                src="{{ $person->photoUrl('medium') }}"
                                alt="{{ $person->photoAltText() }}"
                                width="{{ $person->photo->width }}"
                                height="{{ $person->photo->height }}"
                                class="h-full w-full object-cover object-top"
                                decoding="async"
                            >
                        @else
                            <span class="flex h-full items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                        @endif
                    </div>
                </div>

                <div class="director-detail__body">
                    <p class="kicker">{{ $person->typeLabel() }}</p>
                    <h1 class="director-detail__name">{{ $person->name }}</h1>
                    <p class="director-detail__role">{{ $person->position_title }}</p>

                    @php
                        $tag = $person->governanceTag($chairTypes ?? null);

                        if ($tag !== null && strcasecmp($tag, (string) $person->position_title) === 0) {
                            $tag = null;
                        }
                    @endphp

                    @if ($tag !== null)
                        <p class="person-card__tag mt-3">{{ $tag }}</p>
                    @endif

                    @if ($person->appointed_on !== null || $committees->isNotEmpty())
                        <dl class="director-facts">
                            @if ($person->appointed_on !== null)
                                <div class="director-facts__row">
                                    <dt>Appointed</dt>
                                    <dd>{{ $person->appointed_on->format('j F Y') }}</dd>
                                </div>
                            @endif

                            @if ($committees->isNotEmpty())
                                <div class="director-facts__row">
                                    <dt>Committees</dt>
                                    <dd>
                                        <ul class="director-facts__list">
                                            @foreach ($committees as $row)
                                                <li>
                                                    <a class="link-line" href="{{ route('governance.committees.show', ['slug' => $row['committee']->slug]) }}">{{ $row['committee']->name }}</a>
                                                    <span class="text-muted">— {{ $row['role'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                </div>
            </div>

            @if (filled($person->bio))
                <div class="director-detail__section" data-reveal>
                    <h2 class="company-section__title">Biography</h2>
                    <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
                        {!! $person->bioHtml() !!}
                    </div>
                </div>
            @endif

            @if (filled($person->message))
                <div class="director-detail__section" data-reveal>
                    <h2 class="company-section__title">Message</h2>
                    <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
                        {!! $person->messageHtml() !!}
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
            <a class="link-arrow" href="{{ route('company.leadership') }}">Back to Board of Directors</a>
        </div>
    </section>
@endsection
