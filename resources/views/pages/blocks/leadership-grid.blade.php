{{--
    Leadership — the leaders' own messages, not a board directory.

    The layout adapts to how many leaders are published. A single
    leader gets a grand spread: a large portrait and an oversized
    pull-quote, in the pattern of a "leader speak" feature. Two or
    more get alternating editorial rows — portrait left, then right —
    divided by hairlines. Each feature carries the leader's label
    ("Message from the Managing Director", taken from their position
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

    $query = Person::query()->published()->ordered()->with(['photo', 'groups']);
    $type = (string) ($config['type'] ?? 'all');

    if ($type !== 'all' && LeadershipGroup::query()->where('slug', $type)->exists()) {
        $query->whereHas('groups', fn ($group) => $group->where('slug', $type));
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
                        <figure class="media-frame" data-clip-reveal style="--enter-y: 24px">
                            @if ($photoUrl !== null)
                                <img
                                    src="{{ $photoUrl }}"
                                    alt="{{ $person->photoAltText() }}"
                                    width="{{ $person->photo->width }}"
                                    height="{{ $person->photo->height }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="aspect-[4/5] w-full object-cover object-top"
                                    data-parallax="0.04"
                                >
                            @else
                                <span class="flex aspect-[4/5] items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                            @endif
                        </figure>
                    </div>

                    <div class="{{ $single ? 'lg:col-span-7' : 'lg:col-span-8' }} {{ $flip ? 'lg:order-1' : '' }}">
                        <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                        @if (filled($person->quote))
                            <blockquote class="mt-5 font-serif text-balance text-ink {{ $single ? 'text-[2.4rem] leading-[1.18] lg:text-[2.9rem]' : 'text-[1.8rem] leading-snug lg:text-[2.1rem]' }}" data-reveal style="--reveal-delay: 120ms">
                                &ldquo;{{ $person->quote }}&rdquo;
                            </blockquote>
                        @endif

                        <h3 data-reveal="blur" class="mt-7 font-serif text-[1.6rem] leading-tight text-ink">{{ $person->name }}</h3>
                        <p class="mt-1 text-[15px] font-medium text-muted">{{ $person->position_title }}</p>

                        @if (filled($excerpt))
                            <p class="mt-4 max-w-2xl leading-relaxed text-muted" data-reveal style="--reveal-delay: 240ms">{{ $excerpt }}</p>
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
                         downward clip reveal, staggered content. The
                         dialog lives in the shared partial so the Trust
                         leader's "View full message" opens the same
                         overlay. --}}
                    @include('pages.blocks.partials.leader-message-dialog', [
                        'dialogId' => 'leader-message-'.$person->id,
                        'titleId' => 'leader-message-title-'.$person->id,
                        'photoUrl' => $photoUrl,
                        'photoAlt' => $person->photoAltText(),
                        'initials' => $person->initials(),
                        'name' => $person->name,
                        'positionTitle' => $person->position_title,
                        'quote' => $person->quote,
                        'messageHtml' => $person->messageHtml(),
                    ])
                @endif
            @endforeach
        </div>
    </section>
@endif
