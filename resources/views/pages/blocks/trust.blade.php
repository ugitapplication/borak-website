{{--
    Trust accordion + MD messaging.

    No fallback anywhere: a block with no items and no eyebrow renders
    nothing at all, and an empty quote, description or message renders
    nothing. The accordion works with 0–6 items.

    The RAJUK item makes NO blanket company claim — approval is per
    project, and the item says so; it still needs Sales / Company
    Secretary verification. The Sales & Marketing item carries NO phone
    numbers or email — verified contact details do not exist yet.

    NO board grid, NO Chairperson, and NO stored quote is ever rendered
    here: the Chairperson's stored quote contains the unverified
    "Do good and do well" line, which must not ship.
--}}
@php
    use App\Models\Person;

    $configured = array_values(array_filter(
        (array) ($config['items'] ?? []),
        fn ($item) => is_array($item)
            && trim((string) ($item['title'] ?? '')) !== ''
            && trim((string) ($item['text'] ?? '')) !== '',
    ));

    $items = $configured;

    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

    // Only an explicitly configured, published person renders —
    // an empty choice means no leader.
    $leader = null;
    $leaderPersonId = (int) ($config['leader_person_id'] ?? 0);

    if ($leaderPersonId > 0) {
        $leader = Person::query()
            ->whereKey($leaderPersonId)
            ->published()
            ->with('photo')
            ->first();
    }

    $leaderQuote = trim((string) ($config['leader_quote'] ?? ''));
    $leaderDescription = trim((string) ($config['leader_description'] ?? ''));

    // A long message never renders inline: only a short excerpt plus
    // a "View full message" overlay. The excerpt is cut at a word
    // boundary so it never ends mid-word.
    $leaderMessagePlain = trim(strip_tags((string) ($config['leader_message'] ?? '')));
    $leaderMessageIsLong = mb_strlen($leaderMessagePlain) > 160;
    $leaderMessageExcerpt = null;

    if ($leaderMessageIsLong) {
        $cut = mb_substr($leaderMessagePlain, 0, 160);
        $lastSpace = mb_strrpos($cut, ' ');

        $leaderMessageExcerpt = ($lastSpace !== false ? mb_substr($cut, 0, $lastSpace) : $cut).'…';
    }
@endphp

@if ($items !== [] || $eyebrow !== '')
<section id="trust-{{ $block->uuid }}" class="bg-era-cream text-ink" data-trust data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container pt-16 pb-40 md:pt-24 md:pb-48">
        @if ($eyebrow !== '')
        <p class="text-center text-[11px] font-semibold uppercase tracking-[0.22em] text-era-navy" data-reveal>{{ $eyebrow }}</p>
        @endif

        <div class="mx-auto mt-10 h-20 w-px bg-ink" aria-hidden="true"></div>

        <div class="mt-12 border-t border-ink/10" data-trust-accordion>
            @foreach ($items as $index => $item)
                <div class="border-b border-ink/10">
                    <h3>
                        <button
                            type="button"
                            id="trust-toggle-{{ $block->uuid }}-{{ $index }}"
                            class="group flex w-full cursor-pointer items-center justify-center gap-4 py-8 text-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            aria-expanded="false"
                            aria-controls="trust-panel-{{ $block->uuid }}-{{ $index }}"
                            data-trust-toggle="{{ $index }}"
                        >
                            <span class="font-display text-[clamp(2.25rem,4.5vw,3.75rem)] leading-[1.05] tracking-[-0.01em] text-era-navy uppercase transition-colors duration-300 group-hover:text-brand-500">{{ $item['title'] }}</span>
                            <span class="trust-era__icon shrink-0 text-era-navy transition-colors duration-300 group-hover:text-brand-500" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                            </span>
                        </button>
                    </h3>
                    <div
                        id="trust-panel-{{ $block->uuid }}-{{ $index }}"
                        class="trust-era__panel"
                        data-trust-panel="{{ $index }}"
                        role="region"
                        aria-labelledby="trust-toggle-{{ $block->uuid }}-{{ $index }}"
                        aria-hidden="true"
                    >
                        <div class="trust-era__panel-inner">
                            <p class="mx-auto max-w-2xl pb-10 text-center leading-relaxed text-muted">{{ $item['text'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('trust-{{ $block->uuid }}');
            if (!section) { return; }

            var toggles = Array.prototype.slice.call(section.querySelectorAll('[data-trust-toggle]'));

            toggles.forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    var panel = section.querySelector('[data-trust-panel="' + toggle.getAttribute('data-trust-toggle') + '"]');
                    if (!panel) { return; }

                    var willOpen = !panel.classList.contains('is-open');

                    toggles.forEach(function (other) {
                        var otherPanel = section.querySelector('[data-trust-panel="' + other.getAttribute('data-trust-toggle') + '"]');
                        if (!otherPanel) { return; }
                        other.setAttribute('aria-expanded', 'false');
                        otherPanel.classList.remove('is-open');
                        otherPanel.setAttribute('aria-hidden', 'true');
                    });

                    if (willOpen) {
                        toggle.setAttribute('aria-expanded', 'true');
                        panel.classList.add('is-open');
                        panel.setAttribute('aria-hidden', 'false');
                    }
                });
            });
        })();
    </script>
</section>
@endif

@if ($leader !== null)
    @php $leaderPhotoUrl = $leader->photoUrl('medium'); @endphp
    <section id="trust-leader-{{ $block->uuid }}" class="bg-era-navy text-on-dark" data-trust-leader data-arch data-header-theme="dark" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container grid items-center gap-12 pt-16 pb-40 md:pt-24 md:pb-48 lg:grid-cols-12 lg:gap-16">
            <div class="{{ $leaderPhotoUrl !== null ? 'lg:col-span-7' : 'lg:col-span-12 max-w-3xl' }}" data-reveal>
                <p class="u-eyebrow u-eyebrow--on-dark">Who we are</p>
                @if ($leaderQuote !== '')
                <blockquote data-reveal="blur" class="mt-6 font-serif text-balance text-on-dark text-[1.9rem] leading-snug md:text-[2.4rem]">
                    &ldquo;{{ $leaderQuote }}&rdquo;
                </blockquote>
                @endif
                <p class="mt-6 text-sm font-semibold tracking-[0.14em] text-on-dark-muted uppercase"><a href="{{ $leader->publicUrl() }}" class="transition-colors duration-300 hover:text-on-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $leader->name }}</a> — {{ $leader->position_title }}</p>
                @if ($leaderDescription !== '')
                <p class="mt-8 max-w-xl leading-relaxed text-on-dark/85">{{ $leaderDescription }}</p>
                @endif
                @if ($leaderMessageIsLong)
                    <p class="mt-6 max-w-xl leading-relaxed text-on-dark/85" data-trust-message-excerpt>{{ $leaderMessageExcerpt }}</p>
                @elseif ($leaderMessagePlain !== '')
                    <p class="mt-6 max-w-xl leading-relaxed text-on-dark/85">{{ $leaderMessagePlain }}</p>
                @endif
                <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-3" data-trust-leader-actions>
                    @if ($leaderMessageIsLong)
                        <button
                            type="button"
                            class="link-line cursor-pointer text-[15px] font-medium text-on-dark"
                            data-message-open="trust-message-{{ $block->uuid }}"
                        >View full message</button>
                    @endif
                    <a href="/about-us" class="link-line text-[15px] font-medium text-on-dark">More about us</a>
                </div>
            </div>

            @if ($leaderPhotoUrl !== null)
                <div class="lg:col-span-5" data-reveal>
                    <a href="{{ $leader->publicUrl() }}" class="group block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="{{ $leader->name }} — {{ $leader->position_title }}">
                        <figure class="overflow-hidden bg-white/5" data-parallax="0.04">
                            <img
                                src="{{ $leaderPhotoUrl }}"
                                alt="{{ $leader->photoAltText() }}"
                                width="{{ $leader->photo->width }}"
                                height="{{ $leader->photo->height }}"
                                loading="lazy"
                                decoding="async"
                                class="aspect-[4/5] w-full object-cover object-top transition-transform duration-700 ease-out group-hover:scale-105"
                            >
                        </figure>
                    </a>
                </div>
            @endif
        </div>
    </section>

    @if ($leaderMessageIsLong)
        @include('pages.blocks.partials.leader-message-dialog', [
            'dialogId' => 'trust-message-'.$block->uuid,
            'titleId' => 'trust-message-title-'.$block->uuid,
            'photoUrl' => $leaderPhotoUrl,
            'photoAlt' => $leader->photoAltText(),
            'initials' => $leader->initials(),
            'name' => $leader->name,
            'positionTitle' => $leader->position_title,
            'quote' => $leaderQuote,
            'messageHtml' => nl2br(e($leaderMessagePlain)),
        ])
    @endif
@endif

