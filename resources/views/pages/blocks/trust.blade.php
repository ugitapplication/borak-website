{{--
    Trust accordion + MD messaging — ERA reference design (Phase 3).

    Two parts, one block. First the cream accordion: eyebrow ("A
    place to live — to return year after year", the ERA tagline —
    PLACEHOLDER until Borak approves its own wording), a thin
    vertical divider, then large navy serif titles in capitals,
    centred, each with a thin "+" that rotates to "×" when open,
    separated by hairline dividers. All rows start CLOSED; only one
    opens at a time. The panel expands with a grid-rows animation
    (see motion.css .trust-era__panel).

    CMS-driven: the items come from the block config (a repeater in
    admin), so the editor can add, remove and reorder them — the
    section works with 1 to 6 items. A block with no items configured
    renders the four defaults below, so the section never renders
    empty.

    The copy is the company's own verified seed copy. The RAJUK item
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
    hardcoded); the name and position come from the configured
    Person (admin-entered data, never hardcoded).

    The leader's long message is NEVER rendered inline on the
    homepage — it lives on the About page. When a message is set and
    longer than ~160 characters, only a short excerpt shows, plus a
    "View full message" button that opens the whole message in an
    accessible overlay (focus trap, Esc / backdrop / close button).
    A short message renders inline in full, with no button. An empty
    message renders nothing.

    NO board grid, NO Chairperson, and NO stored quote is ever
    rendered here: the Chairperson's stored quote contains the
    unverified "Do good and do well" line, which must not ship. When
    no leader is configured the leader block renders nothing and the
    accordion still renders.
--}}
@php
    use App\Models\Person;
    use App\Support\Blocks\Types\TrustBlock;

    // CMS config first; a block with no items configured (e.g. a row
    // seeded before the repeater existed) renders the four defaults,
    // so the section never renders empty.
    $configured = array_values(array_filter(
        (array) ($config['items'] ?? []),
        fn ($item) => is_array($item)
            && trim((string) ($item['title'] ?? '')) !== ''
            && trim((string) ($item['text'] ?? '')) !== '',
    ));

    $items = $configured !== [] ? $configured : TrustBlock::defaultItems();

    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

    if ($eyebrow === '') {
        $eyebrow = 'A place to live — to return year after year';
    }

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
    // this block (the retired Quote section's copy), falling back to
    // the verified company line when empty — never hardcoded.
    $leaderQuote = trim((string) ($config['leader_quote'] ?? ''));

    if ($leaderQuote === '') {
        $leaderQuote = TrustBlock::defaultLeaderQuote();
    }

    $leaderDescription = trim((string) ($config['leader_description'] ?? ''));

    if ($leaderDescription === '') {
        $leaderDescription = TrustBlock::defaultLeaderDescription();
    }

    // The leader's long message, plain text. A long message never
    // renders inline: only a short excerpt plus a "View full
    // message" overlay. A short message renders in full, no button.
    $leaderMessagePlain = trim(strip_tags((string) ($config['leader_message'] ?? '')));
    $leaderMessageIsLong = mb_strlen($leaderMessagePlain) > 160;
    $leaderMessageExcerpt = $leaderMessageIsLong
        ? mb_substr($leaderMessagePlain, 0, 160).'…'
        : null;
@endphp

<section id="trust-{{ $block->uuid }}" class="bg-era-cream text-ink" data-trust data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container pt-16 pb-40 md:pt-24 md:pb-48">
        <p class="text-center text-[11px] font-semibold uppercase tracking-[0.22em] text-era-navy" data-reveal>{{ $eyebrow }}</p>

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

@if ($leader !== null)
    @php $leaderPhotoUrl = $leader->photoUrl('medium'); @endphp
    <section id="trust-leader-{{ $block->uuid }}" class="bg-era-navy text-on-dark" data-trust-leader data-arch data-header-theme="dark" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container grid items-center gap-12 pt-16 pb-40 md:pt-24 md:pb-48 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-7" data-reveal>
                <p class="u-eyebrow u-eyebrow--on-dark">Who we are</p>
                <blockquote data-reveal="blur" class="mt-6 font-serif text-balance text-on-dark text-[1.9rem] leading-snug md:text-[2.4rem]">
                    &ldquo;{{ $leaderQuote }}&rdquo;
                </blockquote>
                <p class="mt-6 text-sm font-semibold tracking-[0.14em] text-on-dark-muted uppercase"><a href="{{ $leader->publicUrl() }}" class="transition-colors duration-300 hover:text-on-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $leader->name }}</a> — {{ $leader->position_title }}</p>
                <p class="mt-8 max-w-xl leading-relaxed text-on-dark/85">{{ $leaderDescription }}</p>
                @if ($leaderMessageIsLong)
                    <p class="mt-6 max-w-xl leading-relaxed text-on-dark/85" data-trust-message-excerpt>{{ $leaderMessageExcerpt }}</p>
                    <button
                        type="button"
                        class="link-line mt-4 inline-block cursor-pointer text-[15px] font-medium text-on-dark"
                        data-trust-message-open
                    >View full message</button>
                @elseif ($leaderMessagePlain !== '')
                    <p class="mt-6 max-w-xl leading-relaxed text-on-dark/85">{{ $leaderMessagePlain }}</p>
                @endif
                <a href="/about-us" class="link-line mt-6 inline-block text-[15px] font-medium text-on-dark">More about us</a>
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
        <div
            id="trust-message-modal-{{ $block->uuid }}"
            class="trust-message"
            data-trust-message-modal
            role="dialog"
            aria-modal="true"
            aria-labelledby="trust-message-title-{{ $block->uuid }}"
            aria-hidden="true"
            hidden
        >
            <div class="trust-message__backdrop" data-trust-message-close aria-hidden="true"></div>

            <div class="trust-message__panel" role="document">
                <button type="button" class="trust-message__close" data-trust-message-close aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>

                <p class="u-eyebrow">A message from {{ $leader->name }}</p>

                <h2 id="trust-message-title-{{ $block->uuid }}" class="mt-3 font-serif text-3xl leading-tight text-balance md:text-4xl">
                    {{ $leader->name }}
                </h2>

                <p class="mt-2 text-sm font-semibold uppercase tracking-[0.14em] text-muted">{{ $leader->position_title }}</p>

                <div class="mt-4 leading-relaxed text-muted">{!! nl2br(e($leaderMessagePlain)) !!}</div>
            </div>
        </div>

        <script>
            (function () {
                var modal = document.getElementById('trust-message-modal-{{ $block->uuid }}');
                if (!modal) { return; }

                var leaderSection = document.getElementById('trust-leader-{{ $block->uuid }}');
                var openButton = leaderSection ? leaderSection.querySelector('[data-trust-message-open]') : null;
                var focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
                var lastFocusedElement = null;

                var isOpen = function () {
                    return modal.dataset.open === 'true';
                };

                var setOpen = function (open) {
                    modal.dataset.open = String(open);
                    modal.setAttribute('aria-hidden', String(!open));
                    modal.hidden = !open;

                    if (open) {
                        if (window.__lenis) { window.__lenis.stop(); }
                        lastFocusedElement = document.activeElement;
                        var closeButton = modal.querySelector('button[data-trust-message-close]');
                        if (closeButton) { closeButton.focus(); }
                    } else {
                        if (window.__lenis) { window.__lenis.start(); }
                        if (lastFocusedElement instanceof HTMLElement) { lastFocusedElement.focus(); }
                    }
                };

                var trapFocus = function (event) {
                    if (event.key !== 'Tab' || !isOpen()) { return; }

                    var focusables = Array.prototype.slice.call(modal.querySelectorAll(focusableSelector))
                        .filter(function (element) { return element.offsetParent !== null; });

                    if (focusables.length === 0) { return; }

                    var first = focusables[0];
                    var last = focusables[focusables.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                };

                if (openButton) {
                    openButton.addEventListener('click', function () { setOpen(true); });
                }

                modal.querySelectorAll('[data-trust-message-close]').forEach(function (element) {
                    element.addEventListener('click', function () { setOpen(false); });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && isOpen()) { setOpen(false); }
                });

                modal.addEventListener('keydown', trapFocus);
            })();
        </script>
    @endif
@endif
