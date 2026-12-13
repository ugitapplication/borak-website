{{--
    Trust accordion + MD messaging — ERA reference design (Phase 3).

    Two parts, one block. First the cream accordion: eyebrow (a
    small line in capitals, empty shows none), a thin vertical
    divider, then large navy serif titles in capitals, centred, each
    with a thin "+" that rotates to "×" when open, separated by
    hairline dividers. All rows start CLOSED; only one opens at a
    time. The panel expands with a grid-rows animation
    (see motion.css .trust-era__panel).

    CMS-driven: the items come from the block config (a repeater in
    admin), so the editor can add, remove and reorder them — the
    section works with 0 to 6 items. A block with no items and no
    eyebrow configured renders nothing at all: there is no default
    copy anywhere in this section (HASAN, 2026-12-13 — whatever is
    not there must have NO fallback).

    The seeded accordion copy is the company's own verified seed
    copy. The RAJUK item
    makes NO blanket company claim — approval is per project, and the
    item says so; it still needs Sales / Company Secretary
    verification (port plan §5 Q3). The Sales & Marketing item carries
    NO phone numbers or email — verified contact details do not exist
    yet, and Sales must supply them.

    Second, the MD messaging block below the accordion, in the
    retired Quote section's premium dark-navy design (the standalone
    Quote section left the homepage 2026-12-06 because it duplicated
    this leader — same person, same words, back to back). Dark navy
    surface, "Who we are" eyebrow, a LARGE serif quote, a short
    description, and the leader's LARGE photo on the right. The quote
    and description are CMS-driven fields on this block (never
    hardcoded) and render only when filled — an empty quote shows no
    blockquote, an empty description shows no paragraph; the name and
    position come from the configured Person (admin-entered data,
    never hardcoded).

    The leader's long message is NEVER rendered inline on the
    homepage — it lives on the About page. When a message is set and
    longer than ~160 characters, only a short excerpt shows, cut at a
    word boundary so it never ends mid-word, plus a
    "View full message" button that opens the whole message in the
    site's leader-message dialog — the same full-screen navy overlay
    the leadership grid has always used (native <dialog>, clip
    reveal from the top, portrait + name + quote + full message;
    see pages.blocks.partials.leader-message-dialog). A short
    message renders inline in full, with no button. An empty message
    renders nothing. The two actions ("View full message" and "More
    about us") sit in one flex row with a clear gap, never stuck
    together.

    NO board grid, NO Chairperson, and NO stored quote is ever
    rendered here: the Chairperson's stored quote contains the
    unverified "Do good and do well" line, which must not ship. When
    no leader is configured the leader block renders nothing and the
    accordion still renders.
--}}
@php
    use App\Models\Person;

    // CMS config first. No fallback: a block with no items
    // configured renders no accordion rows, and an empty eyebrow,
    // quote or description renders nothing.
    $configured = array_values(array_filter(
        (array) ($config['items'] ?? []),
        fn ($item) => is_array($item)
            && trim((string) ($item['title'] ?? '')) !== ''
            && trim((string) ($item['text'] ?? '')) !== '',
    ));

    $items = $configured;

    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

    // The single featured leader. Only an explicitly configured,
    // published person renders — an empty choice means no leader.
    $leader = null;
    $leaderPersonId = (int) ($config['leader_person_id'] ?? 0);

    if ($leaderPersonId > 0) {
        $leader = Person::query()
            ->whereKey($leaderPersonId)
            ->published()
            ->with('photo')
            ->first();
    }

    // The leader's quote and description are CMS-driven fields on
    // this block (the retired Quote section's copy). Empty renders
    // nothing — no default is applied.
    $leaderQuote = trim((string) ($config['leader_quote'] ?? ''));
    $leaderDescription = trim((string) ($config['leader_description'] ?? ''));

    // The leader's long message, plain text. A long message never
    // renders inline: only a short excerpt plus a "View full
    // message" overlay. A short message renders in full, no button.
    // The excerpt is cut at a word boundary so it never ends
    // mid-word.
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

