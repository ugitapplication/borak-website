@extends('layouts.site')

@section('content')
    @php
        $facts = $profile->facts();
        $milestones = $profile->normalizedMilestones();
        $values = $profile->normalizedValues();
        $about = $profile->renderedAbout();
        $hasAbout = trim(strip_tags($about->toHtml())) !== '' || str_contains($about->toHtml(), '<img');
        $ipoStatus = (string) config('site.ipo_status');
    @endphp

    <section class="company-hero">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => url('/')],
                ['label' => 'Company'],
            ]" />

            <div class="company-hero__content">
                @if (filled($profile->eyebrow))
                    <p class="kicker">{{ $profile->eyebrow }}</p>
                @endif

                <h1 class="company-hero__title">{{ $profile->heading }}</h1>

                @if (filled($profile->intro))
                    <p class="company-hero__intro">{{ $profile->intro }}</p>
                @endif

                <div class="company-hero__actions">
                    <x-ui.button :href="route('company.leadership')" variant="primary" size="lg">
                        Leadership
                    </x-ui.button>
                    <x-ui.button :href="route('contact')" variant="outline" size="lg">
                        Contact the company
                    </x-ui.button>
                </div>
            </div>
        </div>
    </section>

    @if ($facts !== [])
        <section class="border-b border-line bg-surface" aria-label="Company facts">
            <div class="site-container">
                <dl class="company-facts">
                    @foreach ($facts as $fact)
                        <div class="company-fact">
                            <dt class="company-fact__label">{{ $fact['label'] }}</dt>
                            <dd class="company-fact__value">{{ $fact['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    @if ($hasAbout)
        <section class="section">
            <div class="site-container company-about">
                <div>
                    <p class="kicker">Who we are</p>
                    <h2 class="company-section__title">A company built on delivery</h2>
                    <p class="company-section__intro">
                        The profile below is maintained by the company and published as structured content.
                    </p>
                </div>

                <div class="prose">
                    {!! $about !!}
                </div>
            </div>
        </section>
    @endif

    @if ($milestones !== [])
        <section class="section section--subtle">
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <p class="kicker">History</p>
                        <h2 class="company-section__title">Milestones</h2>
                    </div>

                    @if (filled($profile->history_intro))
                        <p class="company-section__intro">{{ $profile->history_intro }}</p>
                    @endif
                </div>

                <ol class="timeline">
                    @foreach ($milestones as $milestone)
                        <li class="timeline__item">
                            <p class="timeline__year">{{ $milestone['year'] }}</p>
                            <div class="timeline__content">
                                <h3 class="timeline__title">{{ $milestone['title'] }}</h3>

                                @if (filled($milestone['description']))
                                    <p class="timeline__text">{{ $milestone['description'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if (filled($profile->mission) || filled($profile->vision))
        <section class="section">
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <p class="kicker">Direction</p>
                        <h2 class="company-section__title">Mission and vision</h2>
                    </div>
                </div>

                <div class="company-principles">
                    @if (filled($profile->mission))
                        <article class="principle-card">
                            <h3 class="principle-card__title">Mission</h3>
                            <p class="principle-card__text">{{ $profile->mission }}</p>
                        </article>
                    @endif

                    @if (filled($profile->vision))
                        <article class="principle-card">
                            <h3 class="principle-card__title">Vision</h3>
                            <p class="principle-card__text">{{ $profile->vision }}</p>
                        </article>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($values !== [])
        <section class="section section--subtle">
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <p class="kicker">Principles</p>
                        <h2 class="company-section__title">What guides our work</h2>
                    </div>
                </div>

                <ol class="value-grid">
                    @foreach ($values as $index => $value)
                        <li class="value-card">
                            <span class="value-card__index">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="value-card__title">{{ $value['title'] }}</h3>

                            @if (filled($value['description']))
                                <p class="value-card__text">{{ $value['description'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($leadership->isNotEmpty())
        <section class="section">
            <div class="site-container">
                <div class="company-section__header company-section__header--row">
                    <div>
                        <p class="kicker">Leadership</p>
                        <h2 class="company-section__title">The people steering the company</h2>
                    </div>

                    <a class="link-arrow" href="{{ route('company.leadership') }}">View all leadership</a>
                </div>

                <div class="leadership-grid">
                    @foreach ($leadership as $person)
                        @include('company.partials.person-card', ['person' => $person])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (filled($ipoStatus))
        <section class="site-container" aria-label="Investor relations status">
            <div class="notice-band notice-band--brand">
                <div>
                    <p class="kicker">Investor relations</p>
                    <p class="notice-band__text">{{ $ipoStatus }}</p>
                </div>

                <x-ui.button :href="route('contact')" variant="outline" size="md">
                    Contact us
                </x-ui.button>
            </div>
        </section>
    @endif

    @if (filled($profile->registered_address) || filled($profile->head_office))
        <section class="section section--tight">
            <div class="site-container">
                <div class="company-address">
                    <div>
                        <p class="kicker">Registered office</p>

                        @if (filled($profile->head_office))
                            <p class="company-address__name">{{ $profile->head_office }}</p>
                        @endif

                        @if (filled($profile->registered_address))
                            <p class="company-address__text">{{ $profile->registered_address }}</p>
                        @endif
                    </div>

                    <a class="link-arrow" href="{{ route('contact') }}">Contact details</a>
                </div>
            </div>
        </section>
    @endif
@endsection
