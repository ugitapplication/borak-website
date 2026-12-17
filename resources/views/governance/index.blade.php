@extends('layouts.site')

@section('content')
    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if (($heroImage ?? null) !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl {{ ($heroImage ?? null) !== null ? 'pt-32 pb-14 md:pt-40 md:pb-20' : 'py-14 md:py-20' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => 'Governance'],
                ]" />

                <p class="kicker kicker--on-dark mt-7">Governance</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">Corporate Governance</h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">
                    The board, its committees, policies and compliance of BORAK.
                </p>
            </div>
        </div>
    </section>

    @php
        $hasCommittees = $committees->isNotEmpty();
        $hasCodeOfConduct = $codeOfConductDocuments->isNotEmpty();
        $hasPolicies = $policies->isNotEmpty();
    @endphp

    @if ($hasCommittees || $hasCodeOfConduct || $hasPolicies)
        <nav aria-label="On this page" class="leadership-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
            <div class="site-container">
                <ul class="leadership-nav__list">
                    @if ($hasCommittees)
                        <li><a class="leadership-nav__link" href="#board-committees">Board Committees</a></li>
                    @endif
                    @if ($hasCodeOfConduct)
                        <li><a class="leadership-nav__link" href="#code-of-conduct">Code of Conduct</a></li>
                    @endif
                    @if ($hasPolicies)
                        <li><a class="leadership-nav__link" href="#corporate-governance">Corporate Governance</a></li>
                    @endif
                </ul>
            </div>
        </nav>
    @endif

    @if ($hasCommittees)
    <section class="section" id="board-committees">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Board</p>
                    <h2 class="company-section__title"><span class="mr-3 font-serif text-2xl italic text-brand-600 md:text-3xl">01</span>Board Committees</h2>
                </div>
                <p class="company-section__intro">Committees of the board, their charters and members.</p>
            </div>

                <div class="corporate-grid">
                    @foreach ($committees as $committee)
                        @php
                            $chair = $committee->publicChair();
                            $chairRole = $chair !== null ? ($committee->chairRole() ?? $chair->position_title) : null;
                            $otherMembers = $committee->publicMembers();
                            $shownMembers = $otherMembers->take(4);
                            $hiddenMembers = $otherMembers->count() - $shownMembers->count();
                            $totalMembers = $otherMembers->count() + ($chair !== null ? 1 : 0);
                        @endphp
                        <article class="card card--padded card--interactive committee-card" data-reveal>
                            <div class="card__body">
                                @if ($committee->showsTypeLabel())
                                    <p class="card__meta">{{ $committee->typeLabel() }}</p>
                                @endif
                                <h3 class="card__title"><a href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">{{ $committee->name }}</a></h3>
                                @if (trim(strip_tags((string) $committee->charter)) !== '')
                                    <p class="card__text">{{ \Illuminate\Support\Str::limit(trim(strip_tags($committee->charter)), 160) }}</p>
                                @endif

                                @if ($chair !== null)
                                    <div class="committee-card__chair">
                                        @php $chairPhoto = $chair->photoUrl('thumb'); @endphp
                                        @if ($chairPhoto !== null)
                                            <img
                                                src="{{ $chairPhoto }}"
                                                alt=""
                                                width="48"
                                                height="48"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        @else
                                            <span class="committee-card__monogram" aria-hidden="true">{{ $chair->initials() }}</span>
                                        @endif
                                        <div>
                                            @if (filled($chairRole))
                                                <p class="committee-card__role">{{ $chairRole }}</p>
                                            @endif
                                            <p class="committee-card__name">{{ $chair->displayName() }}</p>
                                        </div>
                                    </div>
                                @endif

                                <div class="committee-card__foot">
                                    <div class="committee-card__members">
                                        @if ($shownMembers->isNotEmpty())
                                            <span class="committee-card__avatars">
                                                @foreach ($shownMembers as $member)
                                                    @php $memberPhoto = $member->photoUrl('thumb'); @endphp
                                                    @if ($memberPhoto !== null)
                                                        <img
                                                            src="{{ $memberPhoto }}"
                                                            alt=""
                                                            width="32"
                                                            height="32"
                                                            loading="lazy"
                                                            decoding="async"
                                                        >
                                                    @else
                                                        <span class="committee-card__avatar-monogram" aria-hidden="true">{{ $member->initials() }}</span>
                                                    @endif
                                                @endforeach
                                                @if ($hiddenMembers > 0)
                                                    <span class="committee-card__more" aria-hidden="true">+{{ $hiddenMembers }}</span>
                                                @endif
                                            </span>
                                        @endif
                                        <p class="card__meta">{{ $totalMembers }} {{ $totalMembers === 1 ? 'member' : 'members' }}</p>
                                    </div>
                                    <a class="link-arrow" href="{{ route('governance.committees.show', ['slug' => $committee->slug]) }}">View committee</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

            <p>
                <a class="link-arrow" href="{{ route('governance.committees') }}">All committees</a>
            </p>
        </div>
    </section>
    @endif

    @if ($hasCodeOfConduct)
    <section class="section section--subtle" id="code-of-conduct">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Code of Conduct</p>
                    <h2 class="company-section__title"><span class="mr-3 font-serif text-2xl italic text-brand-600 md:text-3xl">02</span>Code of Conduct</h2>
                </div>
                <p class="company-section__intro">The codes of conduct approved by the board.</p>
            </div>

                <ul class="document-list" data-reveal>
                    @foreach ($codeOfConductDocuments as $document)
                        <li class="document-row">
                            <a class="font-serif text-xl leading-snug text-ink hover:text-brand-700 hover:underline hover:underline-offset-4 md:text-2xl" href="{{ $document->governanceUrl() }}">{{ $document->title }}</a>
                            <span class="text-brand-600" aria-hidden="true">&rarr;</span>
                        </li>
                    @endforeach
                </ul>
        </div>
    </section>
    @endif

    @if ($hasPolicies)
    <section class="section" id="corporate-governance">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Corporate Governance</p>
                    <h2 class="company-section__title"><span class="mr-3 font-serif text-2xl italic text-brand-600 md:text-3xl">03</span>Corporate Governance</h2>
                </div>
                <p class="company-section__intro">Board-approved governance documents.</p>
            </div>

                <ul class="document-list" data-reveal>
                    @foreach ($policies as $document)
                        <li class="document-row">
                            <a class="font-serif text-xl leading-snug text-ink hover:text-brand-700 hover:underline hover:underline-offset-4 md:text-2xl" href="{{ $document->governanceUrl() }}">{{ $document->title }}</a>
                            <span class="text-brand-600" aria-hidden="true">&rarr;</span>
                        </li>
                    @endforeach
                </ul>
        </div>
    </section>
    @endif

    @if (! $hasCommittees && ! $hasCodeOfConduct && ! $hasPolicies)
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="Governance content is not published yet"
                    text="Verified board committees and governance documents will appear here once they are approved by the board and published."
                />
            </div>
        </section>
    @endif
@endsection
