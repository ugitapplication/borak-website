{{--
    About — ERA leader message. One leader's complete first-person
    message: portrait with desktop parallax and a decode-gated
    entrance, mask-rise name, pull-quote, the full text revealing
    paragraph by paragraph, closed by a letter-style sign-off.

    Everything personal comes from the People record — the block only
    chooses who and which side the portrait sits on. A person who is
    unpublished, missing, or has no message written yet renders
    nothing: the page never promises a message that is not there.

    The unverified "Do good and do well" line is omitted here at
    render time: the pull-quote is suppressed when it contains the
    phrase, and any message SENTENCE containing it is dropped. The
    stored People record is never rewritten — the data fix itself is
    the company's call. The rest of the message renders unchanged.

    The stored message comes in two shapes — fresh seeds store
    blank-line paragraphs (richTextHtml wraps each in <p>), while
    older records store one <p> holding every sentence — so the
    filter works sentence by sentence: dropping a whole paragraph
    would make a single-<p> message vanish entirely.
--}}
@php
    use App\Models\Person;

    $person = null;

    if (filled($config['person_id'] ?? null)) {
        $person = Person::query()
            ->published()
            ->with('photo')
            ->find((int) $config['person_id']);
    }

    $messageParagraphs = [];

    if ($person !== null) {
        $rendered = $person->messageHtml();

        foreach (preg_split('/(?<=<\/p>)/', $rendered) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '' || trim(strip_tags($chunk)) === '') {
                continue;
            }

            // Drop only the sentences carrying the phrase. A paragraph
            // without it is kept whole, untouched; a paragraph with it
            // is split on sentence ends (a period with no space after
            // it still splits) and re-joined from the kept sentences.
            if (stripos($chunk, 'do good and do well') !== false) {
                $inner = preg_replace('#^<p[^>]*>#i', '', $chunk);
                $inner = preg_replace('#</p>\s*$#i', '', (string) $inner);

                $sentences = preg_split('/(?<=[.!?])\s*/u', (string) $inner, -1, PREG_SPLIT_NO_EMPTY) ?: [];

                $kept = array_values(array_filter(
                    $sentences,
                    fn ($sentence): bool => stripos($sentence, 'do good and do well') === false,
                ));

                $chunk = $kept !== [] ? '<p>'.trim(implode(' ', $kept)).'</p>' : '';

                if ($chunk === '' || trim(strip_tags($chunk)) === '') {
                    continue;
                }
            }

            $messageParagraphs[] = $chunk;
        }
    }

    $hasMessage = $person !== null && $messageParagraphs !== [];
    $quote = $hasMessage && filled($person->quote) && stripos((string) $person->quote, 'do good') === false
        ? $person->quote
        : null;
    $photoUrl = $hasMessage ? $person->photoUrl('medium') : null;
    $photoRight = ($config['photo_side'] ?? 'left') === 'right';
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
    $companyName = app(\App\Support\Settings\SettingsService::class)->companyName();
@endphp

@if ($hasMessage)
    <section @if ($anchor !== null) id="{{ $anchor }}" @endif class="bg-surface text-ink" data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-16">
                @if ($photoUrl !== null)
                    <div class="lg:col-span-5 {{ $photoRight ? 'lg:order-2' : 'lg:order-1' }}">
                        <figure class="media-frame" data-clip-reveal style="--enter-y: 24px">
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ $person->photoAltText() }}"
                                @if ($person->photo?->width) width="{{ $person->photo->width }}" @endif
                                @if ($person->photo?->height) height="{{ $person->photo->height }}" @endif
                                class="aspect-[4/5] w-full object-cover object-top"
                                loading="lazy"
                                decoding="async"
                                data-parallax="0.04"
                            >
                        </figure>
                    </div>
                @endif

                <div class="{{ $photoUrl !== null ? 'lg:col-span-7' : 'lg:col-span-12 max-w-3xl' }} {{ $photoRight ? 'lg:order-1' : 'lg:order-2' }}">
                    <p class="u-eyebrow" data-reveal>Message from the {{ $person->position_title }}</p>

                    <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">{{ $person->name }}</h2>

                    @if ($quote !== null)
                        <blockquote class="mt-8 border-l-2 border-brand-500 pl-6 font-serif text-2xl leading-snug text-ink md:text-[1.75rem]" data-reveal style="--reveal-delay: 120ms">
                            {{ $quote }}
                        </blockquote>
                    @endif

                    <div class="mt-8 space-y-5 text-lg leading-8 text-ink-soft">
                        @foreach ($messageParagraphs as $paragraph)
                            <div data-reveal style="--reveal-delay: {{ min($loop->index, 5) * 120 }}ms">{!! $paragraph !!}</div>
                        @endforeach
                    </div>

                    <p class="mt-10" data-reveal style="--reveal-delay: 200ms">
                        <span class="block font-serif text-xl text-ink">{{ $person->name }}</span>
                        <span class="mt-1 block text-sm tracking-wide text-muted">{{ $person->position_title }}, {{ $companyName }}</span>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endif
