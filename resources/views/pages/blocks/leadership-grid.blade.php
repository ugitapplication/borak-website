{{--
    Leadership — the leaders' own messages, not a board directory.

    The layout adapts to how many leaders are published. A single
    leader gets a grand spread: a large portrait and an oversized
    pull-quote, in the pattern of a "leader speak" feature. Two or
    more get alternating editorial rows — portrait left, then right —
    divided by hairlines. Each feature carries the leader's label
    ("Message from the Chairperson", taken from their position
    title), their pull-quote, an excerpt of the message, and a
    "Read the message" button that opens the full message in a
    native dialog, so the homepage journey is never broken; the same
    full text lives on the leadership page for sharing and search.
    A leader without a message shows their biography excerpt and no
    button — the feature never promises text that is not there.
--}}
@php
    use App\Enums\LeadershipType;
    use App\Models\Person;

    $query = Person::query()->published()->ordered()->with('photo');
    $type = (string) ($config['type'] ?? 'all');

    if ($type !== 'all' && in_array($type, LeadershipType::values(), true)) {
        $query->where('leadership_type', $type);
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

                    <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink">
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
                    $flip = ! $single && $loop->odd;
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
                    <dialog
                        id="leader-message-{{ $person->id }}"
                        class="max-h-[88vh] w-[min(94vw,46rem)] overflow-y-auto bg-surface p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-[2px]"
                        aria-labelledby="leader-message-title-{{ $person->id }}"
                    >
                        <div class="flex items-start justify-between gap-6 border-b border-line px-6 py-5 sm:px-10">
                            <div class="flex items-center gap-4">
                                @if ($photoUrl !== null)
                                    <img src="{{ $person->photoUrl('thumb') }}" alt="" width="56" height="56" class="h-14 w-14 shrink-0 object-cover" loading="lazy" decoding="async">
                                @endif
                                <div>
                                    <h3 id="leader-message-title-{{ $person->id }}" class="font-serif text-xl leading-tight text-ink">{{ $person->name }}</h3>
                                    <p class="mt-0.5 text-sm text-muted">{{ $person->position_title }}</p>
                                </div>
                            </div>
                            <form method="dialog">
                                <button type="submit" class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center border border-line text-ink transition-colors hover:bg-surface-subtle" aria-label="Close message">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" /></svg>
                                </button>
                            </form>
                        </div>

                        <div class="px-6 py-8 sm:px-10">
                            <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                            @if (filled($person->quote))
                                <blockquote class="mt-5 font-serif text-[1.55rem] leading-snug text-balance text-ink">
                                    &ldquo;{{ $person->quote }}&rdquo;
                                </blockquote>
                            @endif

                            <div class="mt-6 space-y-4 leading-relaxed text-ink-soft">
                                @foreach ($person->messageParagraphs() as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                            </div>

                            <p class="mt-8 border-t border-line pt-5 font-serif text-lg text-ink">{{ $person->name }}</p>
                            <p class="text-sm text-muted">{{ $person->position_title }}</p>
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
                    dialog.addEventListener('click', function (event) {
                        if (event.target === dialog) { dialog.close(); }
                    });
                });
            })();
        </script>
    </section>
@endif
