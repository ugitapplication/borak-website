{{--
    Leadership — the leaders' own messages, not a board directory.

    The layout adapts to how many leaders are published. A single
    leader gets a grand spread: a large portrait and an oversized
    pull-quote, in the pattern of a "leader speak" feature. Two or
    more get alternating editorial rows — portrait left, then right —
    divided by hairlines. Each feature carries the leader's label
    ("Message from the Chairperson", taken from their position
    title), their pull-quote, an excerpt of the message, and a
    "Read the message" button that opens the full message as a
    full-screen reading overlay — a native dialog in the menu
    overlay's navy, clip-revealed language — so the homepage journey
    is never broken; the same full text lives on the leadership page
    for sharing and search.
    A leader without a message shows their biography excerpt and no
    button — the feature never promises text that is not there.
--}}
@php
    use App\Models\LeadershipGroup;
    use App\Models\Person;

    $query = Person::query()->published()->ordered()->with(['photo', 'group']);
    $type = (string) ($config['type'] ?? 'all');

    if ($type !== 'all' && LeadershipGroup::query()->where('slug', $type)->exists()) {
        $query->whereHas('group', fn ($group) => $group->where('slug', $type));
    }

    $people = $query->limit(max(1, min(12, (int) $config['limit'])))->get();
    $single = $people->count() === 1;
@endphp

@if ($people->isNotEmpty())
    <section id="leadership-{{ $block->uuid }}" class="border-t border-line bg-surface text-ink" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between" data-reveal>
                <div class="max-w-2xl">
                    @if (filled($config['eyebrow'] ?? null))
                        <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
                    @endif

                    <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">
                        {{ $config['heading'] }}
                    </h2>

                    @if (filled($config['intro'] ?? null))
                        <p class="mt-4 text-lede leading-relaxed text-muted">{{ $config['intro'] }}</p>
                    @endif
                </div>

                @if (($config['show_link'] ?? true) && Route::has('company.leadership'))
                    <a class="link-arrow shrink-0" href="{{ route('company.leadership') }}">
                        View leadership
                    </a>
                @endif
            </div>

            @foreach ($people as $person)
                @php
                    $hasMessage = filled($person->message);
                    $excerpt = $person->messageExcerpt();
                    $flip = ! $single && $loop->even;
                    $photoUrl = $person->photoUrl('medium');
                @endphp

                <article
                    class="grid items-center gap-8 lg:grid-cols-12 lg:gap-14 {{ $loop->first ? 'mt-14' : 'mt-16 border-t border-line pt-16 lg:mt-20 lg:pt-20' }}"
                    data-reveal
                >
                    <div class="{{ $single ? 'lg:col-span-5' : 'lg:col-span-4' }} {{ $flip ? 'lg:order-2' : '' }}">
                        <div class="aspect-[4/5] overflow-hidden bg-surface-subtle">
                            @if ($photoUrl !== null)
                                <img
                                    src="{{ $photoUrl }}"
                                    alt="{{ $person->photoAltText() }}"
                                    width="{{ $person->photo->width }}"
                                    height="{{ $person->photo->height }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <span class="flex h-full items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="{{ $single ? 'lg:col-span-7' : 'lg:col-span-8' }} {{ $flip ? 'lg:order-1' : '' }}">
                        <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                        @if (filled($person->quote))
                            <blockquote class="mt-5 font-serif text-balance text-ink {{ $single ? 'text-[2.4rem] leading-[1.18] lg:text-[2.9rem]' : 'text-[1.8rem] leading-snug lg:text-[2.1rem]' }}">
                                &ldquo;{{ $person->quote }}&rdquo;
                            </blockquote>
                        @endif

                        <h3 class="mt-7 font-serif text-[1.6rem] leading-tight text-ink">{{ $person->name }}</h3>
                        <p class="mt-1 text-[15px] font-medium text-muted">{{ $person->position_title }}</p>

                        @if (filled($excerpt))
                            <p class="mt-4 max-w-2xl leading-relaxed text-muted">{{ $excerpt }}</p>
                        @endif

                        @if ($hasMessage)
                            <button
                                type="button"
                                class="link-line cta-arrow mt-6 cursor-pointer text-[15px] font-medium text-ink"
                                data-message-open="leader-message-{{ $person->id }}"
                            >
                                Read the message
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </button>
                        @endif
                    </div>
                </article>

                @if ($hasMessage)
                    {{-- The full message as a full-screen reading overlay,
                         in the menu overlay's language: a navy stage, a
                         downward clip reveal, staggered content. --}}
                    <dialog
                        id="leader-message-{{ $person->id }}"
                        class="leader-dialog"
                        aria-labelledby="leader-message-title-{{ $person->id }}"
                    >
                        {{-- The bar sticks while the letter scrolls beneath
                             it: the way out — and whose message this is —
                             never scrolls out of reach. --}}
                        <div class="sticky top-0 z-10 bg-surface-dark/95 backdrop-blur-sm">
                            <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-between px-5 md:h-20 md:px-10 xl:px-14">
                                <div>
                                    <p id="leader-message-title-{{ $person->id }}" class="font-serif text-lg leading-tight text-on-dark">{{ $person->name }}</p>
                                    <p class="text-[13px] text-on-dark-muted">{{ $person->position_title }}</p>
                                </div>
                                <button type="button" class="group flex cursor-pointer items-center gap-3 text-on-dark" aria-label="Close message" data-message-close>
                                    <span class="hidden text-[11px] font-semibold tracking-[0.22em] uppercase sm:block">Close</span>
                                    <span class="flex h-11 w-11 items-center justify-center rounded-full border border-white/25 transition-colors group-hover:bg-white/10">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" /></svg>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="mx-auto w-full max-w-[1440px] px-5 md:px-10 xl:px-14">
                            <div class="mx-auto w-full max-w-3xl py-12 md:py-16">
                                {{-- The portrait stands at the head of the
                                     letter, centred and large — a thumbnail
                                     in the bar above read as an avatar, not
                                     as the author of a formal message. --}}
                                <div class="leader-dialog__item mx-auto aspect-[4/5] w-48 overflow-hidden bg-white/5 md:w-56" style="--leader-delay: 120ms">
                                    @if ($photoUrl !== null)
                                        <img src="{{ $photoUrl }}" alt="{{ $person->photoAltText() }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                    @else
                                        <span class="flex h-full items-center justify-center font-serif text-6xl text-on-dark-muted" aria-hidden="true">{{ $person->initials() }}</span>
                                    @endif
                                </div>

                                <p class="u-eyebrow u-eyebrow--on-dark leader-dialog__item mt-10 text-center" style="--leader-delay: 200ms">Message from the {{ $person->position_title }}</p>

                                @if (filled($person->quote))
                                    <blockquote class="leader-dialog__item mt-6 text-center font-serif text-[2rem] leading-snug text-balance text-on-dark md:text-[2.5rem]" style="--leader-delay: 280ms">
                                        &ldquo;{{ $person->quote }}&rdquo;
                                    </blockquote>
                                @endif

                                <div class="leader-dialog__item mt-8 space-y-4 leading-[1.85] text-on-dark/85" style="--leader-delay: 360ms">
                                    @foreach ($person->messageParagraphs() as $paragraph)
                                        <p>{{ $paragraph }}</p>
                                    @endforeach
                                </div>

                                <div class="leader-dialog__item mt-10 border-t border-white/15 pt-6 text-center" style="--leader-delay: 440ms">
                                    <p class="font-serif text-xl text-on-dark">{{ $person->name }}</p>
                                    <p class="mt-1 text-sm text-on-dark-muted">{{ $person->position_title }}</p>
                                </div>

                                {{-- A reader who finishes the letter finds
                                     the way out where the reading ends. --}}
                                <div class="leader-dialog__item mt-10 text-center" style="--leader-delay: 500ms">
                                    <button type="button" class="cursor-pointer border border-white/25 px-7 py-3 text-[12px] font-semibold tracking-[0.22em] text-on-dark uppercase transition-colors hover:bg-white/10" data-message-close>
                                        Close message
                                    </button>
                                </div>
                            </div>
                        </div>
                    </dialog>
                @endif
            @endforeach
        </div>

        <script>
            (function () {
                var section = document.getElementById('leadership-{{ $block->uuid }}');
                if (!section) { return; }

                section.querySelectorAll('[data-message-open]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var dialog = document.getElementById(button.getAttribute('data-message-open'));
                        if (dialog && typeof dialog.showModal === 'function') {
                            dialog.showModal();
                        }
                    });
                });

                section.querySelectorAll('dialog').forEach(function (dialog) {
                    var closing = false;

                    // Closing plays the reveal in reverse before the
                    // dialog actually closes, so leaving never snaps.
                    function closeDialog() {
                        if (closing) { return; }
                        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                            dialog.close();
                            return;
                        }
                        closing = true;
                        dialog.classList.add('is-closing');
                        var finished = false;
                        function finish() {
                            if (finished) { return; }
                            finished = true;
                            dialog.classList.remove('is-closing');
                            closing = false;
                            dialog.close();
                        }
                        dialog.addEventListener('animationend', function (event) {
                            if (event.target === dialog) { finish(); }
                        }, { once: true });
                        window.setTimeout(finish, 560);
                    }

                    dialog.addEventListener('cancel', function (event) {
                        event.preventDefault();
                        closeDialog();
                    });
                    dialog.addEventListener('click', function (event) {
                        if (event.target === dialog) { closeDialog(); }
                    });
                    dialog.querySelectorAll('[data-message-close]').forEach(function (button) {
                        button.addEventListener('click', closeDialog);
                    });
                });
            })();
        </script>
    </section>
@endif
