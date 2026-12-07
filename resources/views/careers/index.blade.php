{{--
    Careers index — a fixed page built in code (D3). Layout and section
    order live here; only the roles and the Principles / Benefits / FAQ
    copy are dynamic, and both ship empty until HR adds them.

    Sections: Hero (rotating ticker of LIVE open-job titles, never a
    hard-coded list) → Open Roles (search + department/type filters,
    FLIP on filter change) → Principles (dark accordion, admin copy,
    seeded empty) → Benefits (admin rows; hidden until HR adds one) →
    Hiring Steps (no week numbers or time promises until HR confirms)
    → Gallery (draggable stock photos) → General CTA → FAQ (admin
    answers, seeded empty). Dropped: testimonials, numbers, Bangla
    text, cobalt, section numbers, intro curtain.
--}}
@extends('layouts.site')

@php
    $heroOverlay = true;
    $hasFilters = filled($filters['q']) || filled($filters['department']) || filled($filters['type']);
@endphp

@section('content')
    <div class="careers-era">
    {{-- Photographic hero: the team in a bright loft under the dark
         gradient, the statement, the live ticker, and the two ways in.
         The photograph is a stock placeholder (Pexels 3931552) until
         Borak supplies its own. --}}
    <section class="careers-era__hero relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
        <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
            <img
                src="{{ asset('images/careers-hero.jpg') }}"
                alt=""
                width="1125"
                height="750"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                data-hero-photo
                class="hero-photo h-full w-full object-cover object-[35%_50%] md:object-[50%_50%]"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/60 to-surface-dark/20"></div>
            <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
        </div>

        <div class="site-container relative">
            <div class="careers-era__hero-inner">
                <p class="u-eyebrow u-eyebrow--on-dark">Careers at Borak</p>
                <h1 data-reveal="blur" class="careers-era__hero-title">Build your career with Borak.</h1>
                <p class="careers-era__hero-sub">Borak Real Estate has been building homes and workplaces in Dhaka since 1991. This is how to join the team behind them.</p>

                @if ($tickerTitles !== [])
                    <p class="careers-era__ticker" data-ticker data-ticker-titles='@json($tickerTitles)'>
                        <span class="careers-era__ticker-label">Now hiring</span>
                        <span class="careers-era__ticker-viewport"><span class="careers-era__ticker-word" data-ticker-word>{{ $tickerTitles[0] }}</span></span>
                    </p>
                @elseif ($totalListable === 0)
                    <p class="careers-era__ticker" data-ticker>
                        <span class="careers-era__ticker-label">No open roles right now</span>
                    </p>
                @else
                    <p class="careers-era__ticker" data-ticker>
                        <span class="careers-era__ticker-label">No roles match those filters</span>
                    </p>
                @endif

                <div class="careers-era__hero-ctas">
                    <a href="#open-roles" class="careers-era__btn careers-era__btn--light">
                        <span class="careers-era__btn-fill" aria-hidden="true"></span>
                        <span class="careers-era__btn-label"><span>See open roles</span><span aria-hidden="true">See open roles</span></span>
                    </a>
                    <a href="{{ route('careers.general-application') }}" class="careers-era__btn careers-era__btn--ghost-light">
                        <span class="careers-era__btn-fill" aria-hidden="true"></span>
                        <span class="careers-era__btn-label"><span>Send a general application</span><span aria-hidden="true">Send a general application</span></span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Open roles: search + department/type filters, the list, and the
         honest empty state when HR has published nothing yet. --}}
    <section class="careers-era__section" id="open-roles" aria-labelledby="open-roles-heading" data-header-theme="light">
        <div class="site-container">
            <p class="u-eyebrow">Open roles</p>
            <h2 data-reveal="blur" id="open-roles-heading" class="careers-era__section-title">Find your role.</h2>

            <form method="GET" action="{{ route('careers.index') }}" class="careers-era__filters" data-roles-filter>
                <div class="careers-era__filters-grid">
                    <div class="careers-era__field">
                        <label for="careers-q">Search roles</label>
                        <input type="search" id="careers-q" name="q" value="{{ $filters['q'] }}" placeholder="Title, team, or place" autocomplete="off">
                    </div>
                    <div class="careers-era__field">
                        <label for="careers-department">Department</label>
                        <select id="careers-department" name="department">
                            <option value="">All departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department }}" {{ $filters['department'] === $department ? 'selected' : '' }}>{{ $department }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="careers-era__field">
                        <label for="careers-type">Employment type</label>
                        <select id="careers-type" name="type">
                            <option value="">All types</option>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" {{ $filters['type'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="careers-era__filters-actions">
                        <button type="submit" class="careers-era__btn careers-era__btn--primary careers-era__btn--sm">
                            <span class="careers-era__btn-fill" aria-hidden="true"></span>
                            <span class="careers-era__btn-label"><span>Filter</span><span aria-hidden="true">Filter</span></span>
                        </button>
                        @if ($hasFilters)
                            <a class="link-arrow" href="{{ route('careers.index') }}">Clear filters</a>
                        @endif
                    </div>
                </div>
            </form>

            <p class="careers-era__roles-count" data-roles-count>
                @if ($totalListable === 0)
                    No open roles right now
                @elseif ($roles->isEmpty())
                    No roles match those filters
                @else
                    {{ $roles->count() }} {{ $roles->count() === 1 ? 'open role' : 'open roles' }}
                @endif
            </p>

            <div class="careers-era__roles" data-roles-list>
                @if ($totalListable === 0)
                    <div class="careers-era__empty">
                        <p class="careers-era__empty-title">No open roles right now — send a general application.</p>
                        <p>We are not hiring for a named role at the moment. Tell us what you do and attach your CV, and we will contact you when a role fits.</p>
                        <a href="{{ route('careers.general-application') }}" class="careers-era__btn careers-era__btn--primary">
                            <span class="careers-era__btn-fill" aria-hidden="true"></span>
                            <span class="careers-era__btn-label"><span>Send a general application</span><span aria-hidden="true">Send a general application</span></span>
                        </a>
                    </div>
                @elseif ($roles->isEmpty())
                    <div class="careers-era__empty">
                        <p class="careers-era__empty-title">No roles match those filters.</p>
                        <p>Try a different search, or clear the filters to see every open role.</p>
                        <a class="link-arrow" href="{{ route('careers.index') }}">Clear filters</a>
                    </div>
                @else
                    @foreach ($roles as $role)
                        @include('careers.partials.role-card', ['job' => $role])
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    {{-- Principles: a dark accordion of the copy HR wrote. The section
         stays hidden until HR adds at least one active Principle. --}}
    @if ($principles->isNotEmpty())
        <section class="careers-era__section careers-era__section--dark" aria-labelledby="principles-heading" data-header-theme="dark">
            <div class="site-container">
                <p class="u-eyebrow u-eyebrow--on-dark">How we work</p>
                <h2 data-reveal="blur" id="principles-heading" class="careers-era__section-title careers-era__section-title--on-dark">Principles.</h2>
                <div class="careers-era__accordion">
                    @foreach ($principles as $principle)
                        <details class="careers-era__accordion-item" @if ($loop->first) open @endif>
                            <summary class="careers-era__accordion-question">{{ $principle->title }}</summary>
                            <p class="careers-era__accordion-answer">{{ $principle->body }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Benefits: a payslip of the rows HR entered. Hidden until HR
         adds at least one active row. --}}
    @if ($benefits->isNotEmpty())
        <section class="careers-era__section" id="benefits" aria-labelledby="benefits-heading" data-header-theme="light">
            <div class="site-container">
                <p class="u-eyebrow">Benefits</p>
                <h2 data-reveal="blur" id="benefits-heading" class="careers-era__section-title">What you get.</h2>
                <dl class="careers-era__payslip">
                    @foreach ($benefits as $benefit)
                        <div class="careers-era__payslip-row">
                            <dt>{{ $benefit->title }}</dt>
                            <dd>{{ $benefit->body }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    {{-- Hiring steps: the process, in code. No week numbers and no time
         promises anywhere — none have been confirmed by HR. --}}
    <section class="careers-era__section" aria-labelledby="hiring-steps-heading" data-header-theme="light">
        <div class="site-container">
            <p class="u-eyebrow">Hiring</p>
            <h2 data-reveal="blur" id="hiring-steps-heading" class="careers-era__section-title">How hiring works.</h2>
            <ol class="careers-era__steps">
                <li class="careers-era__step">
                    <span class="careers-era__step-num" aria-hidden="true">1</span>
                    <h3 class="careers-era__step-title">Apply</h3>
                    <p>Send your CV and a short note about the role you want. A general application works too.</p>
                </li>
                <li class="careers-era__step">
                    <span class="careers-era__step-num" aria-hidden="true">2</span>
                    <h3 class="careers-era__step-title">Conversation</h3>
                    <p>If your application looks like a fit, we call you for a first conversation about the role and about you.</p>
                </li>
                <li class="careers-era__step">
                    <span class="careers-era__step-num" aria-hidden="true">3</span>
                    <h3 class="careers-era__step-title">Interview</h3>
                    <p>You meet the people you would work with, and see the work up close.</p>
                </li>
                <li class="careers-era__step">
                    <span class="careers-era__step-num" aria-hidden="true">4</span>
                    <h3 class="careers-era__step-title">Offer</h3>
                    <p>If it is a fit on both sides, we make you an offer in writing.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- Gallery: draggable stock photographs of the work. Drag is off
         under reduced motion, where the strip stacks instead. --}}
    <section class="careers-era__section" aria-labelledby="gallery-heading" data-header-theme="light">
        <div class="site-container">
            <div class="careers-era__gallery-head">
                <div>
                    <p class="u-eyebrow">Gallery</p>
                    <h2 data-reveal="blur" id="gallery-heading" class="careers-era__section-title">At work.</h2>
                </div>
                <div class="careers-era__gallery-nav">
                    <button type="button" class="careers-era__gallery-arrow" data-gallery-prev aria-label="Previous photo">&larr;</button>
                    <button type="button" class="careers-era__gallery-arrow" data-gallery-next aria-label="Next photo">&rarr;</button>
                </div>
            </div>
        </div>
        <div class="careers-era__gallery" data-lenis-prevent>
            <div class="careers-era__gallery-track" data-gallery-track>
                <figure class="careers-era__gallery-item">
                    <img src="{{ asset('images/careers-gallery-1.jpg') }}" alt="Two engineers reviewing construction blueprints" width="1125" height="750" loading="lazy" decoding="async" draggable="false">
                </figure>
                <figure class="careers-era__gallery-item">
                    <img src="{{ asset('images/careers-gallery-2.jpg') }}" alt="A female engineer studying a technical blueprint at her workspace" width="1125" height="750" loading="lazy" decoding="async" draggable="false">
                </figure>
                <figure class="careers-era__gallery-item">
                    <img src="{{ asset('images/careers-gallery-3.jpg') }}" alt="Colleagues collaborating in a bright, modern office" width="1125" height="750" loading="lazy" decoding="async" draggable="false">
                </figure>
                <figure class="careers-era__gallery-item">
                    <img src="{{ asset('images/careers-gallery-4.jpg') }}" alt="Two professionals in discussion in a modern office with a large window" width="1125" height="750" loading="lazy" decoding="async" draggable="false">
                </figure>
            </div>
        </div>
    </section>

    {{-- General CTA: the way in when no named role fits. Contact comes
         from Settings, never from a hard-coded address. --}}
    <section class="careers-era__section careers-era__section--cta" aria-labelledby="general-cta-heading" data-header-theme="light">
        <div class="site-container">
            <p class="u-eyebrow">General application</p>
            <h2 data-reveal="blur" id="general-cta-heading" class="careers-era__section-title">No open role fits you?</h2>
            <p class="careers-era__cta-text">Send a general application with your CV. We keep it on file and contact you when a role fits.</p>
            <a href="{{ route('careers.general-application') }}" class="careers-era__btn careers-era__btn--primary">
                <span class="careers-era__btn-fill" aria-hidden="true"></span>
                <span class="careers-era__btn-label"><span>Send a general application</span><span aria-hidden="true">Send a general application</span></span>
            </a>
            @if (filled($contact['email'] ?? null) || filled($contact['phone'] ?? null))
                <p class="careers-era__cta-contact">
                    Or write to us
                    @if (filled($contact['email'] ?? null))
                        <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                    @endif
                    @if (filled($contact['email'] ?? null) && filled($contact['phone'] ?? null))
                        or call
                    @endif
                    @if (filled($contact['phone'] ?? null))
                        <a href="tel:{{ preg_replace('/[^+\d]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a>
                    @endif
                </p>
            @endif
        </div>
    </section>

    {{-- FAQ: the answers HR wrote. The section stays hidden until HR
         adds at least one active answer. --}}
    @if ($faqs->isNotEmpty())
        <section class="careers-era__section" aria-labelledby="faq-heading" data-header-theme="light">
            <div class="site-container careers-era__faq-grid">
                <div>
                    <p class="u-eyebrow">Questions</p>
                    <h2 data-reveal="blur" id="faq-heading" class="careers-era__section-title">Before you apply.</h2>
                </div>
                <div>
                    @foreach ($faqs as $faq)
                        <details class="careers-era__faq-item">
                            <summary class="careers-era__faq-question">{{ $faq->title }}</summary>
                            <div class="careers-era__faq-answer-wrap">
                                <div class="careers-era__faq-answer-inner">
                                    <p class="careers-era__faq-answer">{{ $faq->body }}</p>
                                </div>
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    </div>

    <script>
        (function () {
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Hero ticker: rotates the titles of the roles currently
            // listed, one word at a time, 2300ms apart. Pauses on
            // hover. Static when there is one title or none, and static
            // under reduced motion. The titles are read from the
            // element each tick, so a filter change refreshes them.
            var holder = document.querySelector('[data-ticker]');
            var word = document.querySelector('[data-ticker-word]');
            var tickerIndex = 0;
            var tickerTimer = null;
            var currentTitles = function () {
                if (!holder) return [];
                try { return JSON.parse(holder.dataset.tickerTitles || '[]'); } catch (e) { return []; }
            };
            var tickerNext = function () {
                var titles = currentTitles();
                if (titles.length < 2 || !word) return;
                // Capture the element and the next title now: a filter
                // change can swap the ticker mid-transition, and the
                // timeout below must not write into the new element.
                var el = word;
                tickerIndex = (tickerIndex + 1) % titles.length;
                var nextTitle = titles[tickerIndex];
                el.classList.add('is-exiting');
                window.setTimeout(function () {
                    if (!el.isConnected) return;
                    el.textContent = nextTitle;
                    el.style.transition = 'none';
                    el.classList.remove('is-exiting');
                    el.classList.add('is-entering');
                    void el.offsetWidth;
                    el.style.transition = '';
                    el.classList.remove('is-entering');
                }, 650);
            };
            var tickerStart = function () {
                if (tickerTimer) return;
                tickerTimer = window.setInterval(tickerNext, 2300);
            };
            var tickerStop = function () {
                if (tickerTimer) { window.clearInterval(tickerTimer); tickerTimer = null; }
            };
            if (holder && word && !reduceMotion) {
                holder.addEventListener('mouseenter', tickerStop);
                holder.addEventListener('mouseleave', tickerStart);
                tickerStart();
            }

            // Role filters: fetch the filtered list and FLIP the cards
            // into their new positions. A failed fetch falls back to a
            // normal form submit, and the form still works with no JS.
            var form = document.querySelector('[data-roles-filter]');
            var list = document.querySelector('[data-roles-list]');
            var count = document.querySelector('[data-roles-count]');
            if (form && list) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var params = new URLSearchParams();
                    new FormData(form).forEach(function (value, key) {
                        if (value !== '') params.append(key, value);
                    });
                    var url = form.action.split('?')[0] + (params.toString() ? '?' + params.toString() : '');
                    var before = new Map();
                    list.querySelectorAll('[data-job-id]').forEach(function (card) {
                        before.set(card.dataset.jobId, card.getBoundingClientRect());
                    });
                    fetch(url, { headers: { 'Accept': 'text/html' } })
                        .then(function (response) {
                            if (!response.ok) throw new Error('Filter request failed');
                            return response.text();
                        })
                        .then(function (html) {
                            var doc = new DOMParser().parseFromString(html, 'text/html');
                            var newList = doc.querySelector('[data-roles-list]');
                            var newCount = doc.querySelector('[data-roles-count]');
                            if (!newList) throw new Error('No roles list in response');
                            list.innerHTML = newList.innerHTML;
                            if (count && newCount) count.textContent = newCount.textContent;
                            window.history.pushState(null, '', url);
                            // The ticker follows the filtered list: swap
                            // its titles and restart from the first one.
                            var newTicker = doc.querySelector('[data-ticker]');
                            if (newTicker && holder) {
                                holder.innerHTML = newTicker.innerHTML;
                                if (newTicker.dataset.tickerTitles) {
                                    holder.dataset.tickerTitles = newTicker.dataset.tickerTitles;
                                } else {
                                    delete holder.dataset.tickerTitles;
                                }
                                word = holder.querySelector('[data-ticker-word]');
                                tickerIndex = 0;
                            }
                            if (reduceMotion) return;
                            list.querySelectorAll('[data-job-id]').forEach(function (card) {
                                var old = before.get(card.dataset.jobId);
                                if (!old) {
                                    card.style.opacity = '0';
                                    card.style.transition = 'opacity 0.32s cubic-bezier(0.16, 1, 0.3, 1)';
                                    requestAnimationFrame(function () { card.style.opacity = '1'; });
                                    window.setTimeout(function () { card.style.transition = ''; card.style.opacity = ''; }, 400);
                                    return;
                                }
                                var next = card.getBoundingClientRect();
                                var dx = old.left - next.left;
                                var dy = old.top - next.top;
                                if (dx === 0 && dy === 0) return;
                                card.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
                                card.style.transition = 'none';
                                requestAnimationFrame(function () {
                                    card.style.transition = 'transform 0.32s cubic-bezier(0.16, 1, 0.3, 1)';
                                    card.style.transform = '';
                                    window.setTimeout(function () { card.style.transition = ''; card.style.transform = ''; }, 400);
                                });
                            });
                        })
                        .catch(function () {
                            form.submit();
                        });
                });
                // Changing a select applies the filter at once, so the
                // cards FLIP on the filter change itself. The search box
                // still needs the Filter button (or Enter).
                form.querySelectorAll('select').forEach(function (select) {
                    select.addEventListener('change', function () {
                        form.requestSubmit();
                    });
                });
            }

            // Gallery: drag to scroll, plus prev/next arrows. No drag
            // under reduced motion — the strip stacks instead.
            var track = document.querySelector('[data-gallery-track]');
            if (track && !reduceMotion) {
                var down = false;
                var startX = 0;
                var startScroll = 0;
                track.addEventListener('pointerdown', function (event) {
                    down = true;
                    startX = event.clientX;
                    startScroll = track.scrollLeft;
                    track.setPointerCapture(event.pointerId);
                    track.classList.add('is-dragging');
                });
                track.addEventListener('pointermove', function (event) {
                    if (!down) return;
                    track.scrollLeft = startScroll - (event.clientX - startX);
                });
                var endDrag = function () {
                    down = false;
                    track.classList.remove('is-dragging');
                };
                track.addEventListener('pointerup', endDrag);
                track.addEventListener('pointercancel', endDrag);
                document.querySelectorAll('[data-gallery-prev], [data-gallery-next]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var card = track.querySelector('.careers-era__gallery-item');
                        var step = card ? card.getBoundingClientRect().width + 24 : 320;
                        track.scrollBy({ left: button.hasAttribute('data-gallery-next') ? step : -step, behavior: 'smooth' });
                    });
                });
            }
        })();
    </script>
@endsection
