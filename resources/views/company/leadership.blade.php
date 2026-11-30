@extends('layouts.site')

@section('content')
    <section class="company-hero company-hero--compact">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'About Us', 'url' => url('/about-us')],
                ['label' => 'Leadership'],
            ]" />

            <div class="company-hero__content">
                <p class="kicker">Company</p>
                <h1 class="company-hero__title">Leadership</h1>
                <p class="company-hero__intro">
                    Board and executive records published by the company.
                </p>
            </div>
        </div>
    </section>

    @if ($groups->isEmpty())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="Leadership profiles are not published yet"
                    text="Verified leadership records will appear here once they are published in the admin panel."
                />
            </div>
        </section>
    @else
        @foreach ($groups as $group)
            <section class="section{{ $loop->even ? ' section--subtle' : '' }}">
                <div class="site-container">
                    <div class="company-section__header">
                        <div>
                            <p class="kicker">{{ $group['group']?->name ?? 'Leadership' }}</p>
                            <h2 class="company-section__title">{{ $group['group']?->name ?? 'Leadership' }}</h2>

                            @if (filled($group['group']?->description))
                                <p class="company-section__intro">{{ $group['group']->description }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="leadership-grid">
                        @foreach ($group['people'] as $person)
                            @include('company.partials.person-card', ['person' => $person])
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    @endif

    @php
        $messengers = collect($groups)
            ->flatMap(fn ($group) => $group['people'] ?? [])
            ->filter(fn ($person) => filled($person->message))
            ->values();
    @endphp

    @if ($messengers->isNotEmpty())
        <section class="section">
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <p class="kicker">Messages</p>
                        <h2 class="company-section__title">Messages from our leadership</h2>
                    </div>
                </div>

                @foreach ($messengers as $person)
                    <article id="message-{{ $person->id }}" class="grid gap-8 lg:grid-cols-12 lg:gap-12 {{ $loop->first ? 'mt-10' : 'mt-14 border-t border-line pt-14' }}">
                        <div class="lg:col-span-3">
                            <div class="aspect-[4/5] overflow-hidden bg-surface-subtle">
                                @if ($person->photoUrl('medium') !== null)
                                    <img src="{{ $person->photoUrl('medium') }}" alt="{{ $person->photoAltText() }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                @else
                                    <span class="flex h-full items-center justify-center font-serif text-6xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="lg:col-span-9">
                            <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                            @if (filled($person->quote))
                                <blockquote class="mt-4 font-serif text-[1.7rem] leading-snug text-balance text-ink">
                                    &ldquo;{{ $person->quote }}&rdquo;
                                </blockquote>
                            @endif

                            <div class="mt-5 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
                                @foreach ($person->messageParagraphs() as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                            </div>

                            <p class="mt-7 font-serif text-lg text-ink">{{ $person->name }}</p>
                            <p class="text-sm text-muted">{{ $person->position_title }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ url('/about-us') }}">Back to About us</a>
        </div>
    </section>
@endsection
