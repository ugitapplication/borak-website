{{--
    Trust accordion + single leader — ERA reference design (Phase 3).

    Cream section. Eyebrow ("A place to live — to return year after
    year", the ERA tagline — PLACEHOLDER until Borak approves its own
    wording), a thin vertical divider, then the accordion: large navy
    serif titles in capitals, centred, each with a thin "+" that
    rotates to "×" when open, separated by hairline dividers. All
    rows start CLOSED; only one opens at a time. The panel expands
    with a grid-rows animation (see motion.css .trust-era__panel).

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

    Leader: ONE person below the accordion (the Founder & Managing
    Director on seeded homepages) — portrait, admin-entered name and
    position, and an optional admin-entered message. NO board grid,
    NO Chairperson, and NO stored quote is ever rendered here: the
    Chairperson's stored quote contains the unverified "Do good and
    do well" line, which must not ship. When no leader is configured
    the leader block renders nothing and the accordion still renders.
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

    $leaderMessage = trim((string) ($config['leader_message'] ?? ''));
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

        @if ($leader !== null)
            @php $leaderPhotoUrl = $leader->photoUrl('medium'); @endphp
            <div class="mt-16 border-t border-ink/10 pt-16 md:mt-20 md:pt-20" data-trust-leader data-reveal>
                <article class="mx-auto max-w-2xl text-center">
                    <a href="{{ $leader->publicUrl() }}" class="group mx-auto block w-56 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="{{ $leader->name }} — {{ $leader->position_title }}">
                        <div class="aspect-[4/5] w-full overflow-hidden bg-surface-subtle">
                            @if ($leaderPhotoUrl !== null)
                                <img
                                    src="{{ $leaderPhotoUrl }}"
                                    alt="{{ $leader->photoAltText() }}"
                                    width="{{ $leader->photo->width }}"
                                    height="{{ $leader->photo->height }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover object-top transition-transform duration-700 ease-out group-hover:scale-105"
                                >
                            @else
                                <span class="flex h-full items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $leader->initials() }}</span>
                            @endif
                        </div>
                    </a>
                    <h3 class="mt-6 font-serif text-2xl leading-tight text-ink">
                        <a href="{{ $leader->publicUrl() }}" class="transition-colors duration-300 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $leader->name }}</a>
                    </h3>
                    <p class="mt-2 text-sm font-semibold uppercase tracking-[0.14em] text-muted">{{ $leader->position_title }}</p>
                    @if ($leaderMessage !== '')
                        <p class="mx-auto mt-6 max-w-2xl leading-relaxed text-muted">{{ $leaderMessage }}</p>
                    @endif
                </article>
            </div>
        @endif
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
