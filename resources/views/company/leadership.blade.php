@extends('layouts.site')

@section('content')
    {{-- A photographic hero like the projects listing: a published
         project's cover under the dark gradient (deep navy when no
         cover exists), breadcrumbs, and the page intro. The cover
         uses the homepage Direction B treatment — decode-gated
         kenburns (data-hero-photo + .hero-photo, motion.css) with a
         slow parallax drift — and the headline rises word by word
         through the mask (data-word-reveal). --}}
    <section class="leadership-hero relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
        @if (($heroImage ?? null) !== null)
            <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    loading="eager"
                    fetchpriority="high"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl {{ ($heroImage ?? null) !== null ? 'pt-32 pb-14 md:pt-40 md:pb-20' : 'py-14 md:py-20' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => 'About Us', 'url' => url('/about-us')],
                    ['label' => 'Leadership'],
                ]" />

                <p class="u-eyebrow u-eyebrow--on-dark mt-7">Company</p>
                <h1 class="mt-3 font-serif text-hero font-normal text-balance" data-word-reveal><span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 340ms">Leadership</span></span></span></h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">
                    The board, executives and management teams leading the company.
                </p>
            </div>
        </div>
    </section>

    @if ($board->isEmpty() && $executiveGroups->isEmpty())
        <section class="section">
            <div class="site-container">
                <x-ui.empty-state
                    title="Leadership profiles are not published yet"
                    text="Verified leadership records will appear here once they are published in the admin panel."
                />
            </div>
        </section>
    @else
        <nav aria-label="On this page" class="leadership-nav sticky-under-header sticky top-16 z-30 border-b border-line bg-surface/95 backdrop-blur">
            <div class="site-container">
                <ul class="leadership-nav__list">
                    <li><a class="leadership-nav__link" href="#board-of-directors">Board</a></li>
                    @if ($executiveGroups->isNotEmpty())
                        <li><a class="leadership-nav__link" href="#executive-leadership">Executives</a></li>
                    @endif
                </ul>
            </div>
        </nav>

        <section class="section" id="board-of-directors" aria-labelledby="board-heading">
            {{-- No data-reveal on this container: it is taller than the observer can ever reveal on mobile (threshold 0.15 needs 15% of the container visible at once), so the whole section stayed invisible. The heading and cards reveal individually. --}}
            <div class="site-container">
                <div class="company-section__header">
                    <div>
                        <p class="kicker">{{ $boardGroup?->name ?? 'Board of Directors' }}</p>
                        <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink" id="board-heading">{{ $boardGroup?->name ?? 'Board of Directors' }}</h2>

                        @if (filled($boardGroup?->description))
                            <p class="company-section__intro">{{ $boardGroup->description }}</p>
                        @endif
                    </div>
                </div>

                @if ($board->isEmpty())
                    <p class="text-muted">Board profiles are not published yet.</p>
                @else
                    <div class="leadership-grid">
                        @foreach ($board as $member)
                            @include('company.partials.person-card', ['person' => $member['person'], 'role' => $member['designation'], 'delay' => min($loop->index, 5) * 120])
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($executiveGroups->isNotEmpty())
            <section class="section section--subtle" id="executive-leadership" aria-labelledby="executives-heading">
                {{-- No data-reveal here either — same reason as the Board container above. --}}
                <div class="site-container">
                    <div class="company-section__header">
                        <div>
                            <p class="kicker">Executive Leadership</p>
                            <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink" id="executives-heading">Executive Leadership</h2>
                        </div>
                    </div>

                    @foreach ($executiveGroups as $group)
                        <div id="{{ $group['group']->slug }}" class="{{ $loop->first ? '' : 'mt-14 border-t border-line pt-14' }}">
                            <p class="u-eyebrow">{{ $group['group']->name }}</p>

                            @if (filled($group['group']->description))
                                <p class="company-section__intro mt-3 max-w-3xl">{{ $group['group']->description }}</p>
                            @endif

                            <div class="leadership-grid mt-8">
                                @foreach ($group['members'] as $member)
                                    @include('company.partials.person-card', ['person' => $member['person'], 'role' => $member['designation'], 'delay' => min($loop->index, 5) * 120])
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif

    <section class="section section--tight">
        <div class="site-container">
            <a class="link-arrow" href="{{ url('/about-us') }}">Back to About us</a>
        </div>
    </section>
@endsection
