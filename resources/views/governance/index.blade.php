@extends('layouts.site')

@section('content')
    {{-- A photographic hero like /company/leadership: a published project's
         cover under the dark gradient (deep navy when no cover exists),
         breadcrumbs, the page intro, and anchor navigation to the three
         governance pillars. --}}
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

    {{-- Sticky section navigation, same pattern as /company/leadership. --}}
    <nav aria-label="On this page" class="leadership-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="site-container">
            <ul class="leadership-nav__list">
                <li><a class="leadership-nav__link" href="#board-committees">Board Committees</a></li>
                <li><a class="leadership-nav__link" href="#policies">Policies</a></li>
                <li><a class="leadership-nav__link" href="#compliance">Compliance</a></li>
                <li><a class="leadership-nav__link" href="{{ route('company.leadership') }}#board-of-directors">Board of Directors</a></li>
            </ul>
        </div>
    </nav>

    <section class="section" id="board-committees">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Board</p>
                    <h2 class="company-section__title">Board committees</h2>
                </div>
                <p class="company-section__intro">Committees of the board, their charters and members.</p>
            </div>

            @if ($committees->isEmpty())
                <x-ui.empty-state
                    title="Committees are not published yet"
                    text="Verified board committees will appear here once they are published in the admin panel."
                />
            @else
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
                                @if (filled($committee->charter))
                                    <p class="card__text">{{ \Illuminate\Support\Str::limit($committee->charter, 160) }}</p>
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
            @endif

            <p>
                <a class="link-arrow" href="{{ route('governance.committees') }}">All committees</a>
            </p>
        </div>
    </section>

    <section class="section section--subtle" id="policies">
        <div class="site-container">
            <div class="company-section__header" data-reveal>
                <div>
                    <p class="kicker">Policies</p>
                    <h2 class="company-section__title">Policies</h2>
                </div>
                <p class="company-section__intro">Board-approved policies of BORAK.</p>
            </div>

            @if ($policies->isEmpty())
                <x-ui.empty-state
                    title="Policies are not published yet"
                    text="Verified policies will be published here once they are approved by the board."
                />
            @else
                <div data-reveal>
                    @include('investors.partials.document-list', ['documents' => $policies])
                </div>
            @endif

            <p>
                <a class="link-arrow" href="{{ route('governance.policies') }}">All policies</a>
            </p>
        </div>
    </section>

    <section class="section bg-surface-dark text-on-dark" id="compliance">
        <div class="site-container">
            <div class="max-w-3xl py-4 md:py-8" data-reveal>
                <p class="kicker kicker--on-dark">Governance framework</p>
                <h2 class="mt-3 font-serif text-3xl leading-tight font-normal text-balance md:text-4xl">Compliance</h2>
                <p class="mt-4 max-w-xl text-lg leading-8 text-on-dark-muted">
                    Corporate governance compliance of BORAK — the governance statement, code of conduct and board committees.
                </p>
                <div class="company-hero__actions">
                    <a class="link-arrow link-arrow--on-dark" href="{{ route('governance.compliance') }}">Read the compliance statement</a>
                    <a class="link-arrow link-arrow--on-dark" href="{{ route('governance.policies') }}">All policies</a>
                </div>
            </div>
        </div>
    </section>
@endsection
