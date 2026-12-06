{{--
    Trust accordion + Leadership strip — ERA (Phase 3).

    Four trust items (Developer / Sales & Marketing / RAJUK approved /
    Since 1991) as a single-open accordion, with the board leadership
    strip beneath it. The accordion copy is fixed in code: the
    Developer and Since 1991 items come from the company's own
    verified seed copy; the Sales & Marketing item carries NO phone
    numbers or email — verified contact details do not exist yet, and
    Sales must supply them. The RAJUK item makes NO blanket company
    claim: approval is per project, and the item says so — it still
    needs Sales / Company Secretary verification (port plan §5 Q3).

    The leadership strip pulls the board group from the CMS — names,
    positions and portraits are admin-entered data, never invented.
    It deliberately renders NO quotation: the Chairperson's stored
    quote contains the unverified "Do good and do well" line, which
    must not ship.
--}}
@php
    use App\Models\LeadershipGroup;

    $items = [
        [
            'id' => 'developer',
            'title' => 'Developer',
            'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991. A concern of the Unique Group, one of the largest and foremost diversified business entities in the country.',
        ],
        [
            'id' => 'sales',
            'title' => 'Sales & Marketing',
            'text' => 'Our sales team handles availability, payment plans and site visits. Send an enquiry through the contact page and the team will help you find the right home.',
        ],
        [
            'id' => 'rajuk',
            'title' => 'RAJUK approved',
            'text' => 'RAJUK approval is granted per project, not to the company as a whole. Each project page shows its own approval reference where one exists, and full documentation is available from the sales office on request.',
        ],
        [
            'id' => 'since-1991',
            'title' => 'Since 1991',
            'text' => 'Three decades of landmarks: from the 20-storied Unique Trade Centre — the country\u2019s first intelligent commercial complex with multi-level basements — to the 23-storied Westin Dhaka, the first self-owned real five-star hotel in Bangladesh.',
        ],
    ];

    $board = LeadershipGroup::board();
    $leaders = $board !== null
        ? $board->people()->published()->ordered()->with('photo')->get()
        : collect();
@endphp

<section id="trust-{{ $block->uuid }}" class="border-t border-line bg-surface text-ink" data-trust data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container pt-16 pb-40 md:pt-24 md:pb-48">
        <div class="max-w-2xl" data-reveal>
            <p class="u-eyebrow">Why Borak</p>
            <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">A name Dhaka trusts</h2>
        </div>

        <div class="mt-12 border-t border-line" data-trust-accordion>
            @foreach ($items as $item)
                <div class="border-b border-line">
                    <h3>
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center justify-between gap-6 py-6 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="trust-panel-{{ $block->uuid }}-{{ $item['id'] }}"
                            data-trust-toggle="{{ $item['id'] }}"
                        >
                            <span class="font-serif text-[1.6rem] leading-tight text-ink md:text-[1.9rem]">{{ $item['title'] }}</span>
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-line text-ink transition-transform duration-300 [transition-timing-function:cubic-bezier(0.16,1,0.3,1)]" data-trust-icon aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                            </span>
                        </button>
                    </h3>
                    <div
                        id="trust-panel-{{ $block->uuid }}-{{ $item['id'] }}"
                        class="trust-era__panel{{ $loop->first ? ' is-open' : '' }}"
                        data-trust-panel="{{ $item['id'] }}"
                        @if (! $loop->first) hidden @endif
                    >
                        <p class="max-w-2xl pb-7 leading-relaxed text-muted">{{ $item['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($leaders->isNotEmpty())
            <div class="mt-16 md:mt-20" data-reveal>
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-4">
                    <div>
                        <p class="u-eyebrow">Leadership</p>
                        <h3 class="mt-3 font-serif text-[1.8rem] leading-tight text-ink md:text-[2.1rem]">{{ $board->name }}</h3>
                    </div>
                    @if (Route::has('company.leadership'))
                        <a class="link-arrow shrink-0" href="{{ route('company.leadership') }}">View leadership</a>
                    @endif
                </div>

                <div class="mt-10 grid gap-8 sm:grid-cols-2 {{ $leaders->count() > 2 ? 'lg:grid-cols-4' : 'lg:max-w-3xl' }}">
                    @foreach ($leaders as $person)
                        @php $photoUrl = $person->photoUrl('medium'); @endphp
                        <article data-reveal @if (! $loop->first) style="transition-delay: {{ min($loop->index, 5) * 80 }}ms" @endif>
                            <a href="{{ $person->publicUrl() }}" class="group block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="{{ $person->name }} — {{ $person->position_title }}">
                                <div class="aspect-[4/5] overflow-hidden bg-surface-subtle">
                                    @if ($photoUrl !== null)
                                        <img
                                            src="{{ $photoUrl }}"
                                            alt="{{ $person->photoAltText() }}"
                                            width="{{ $person->photo->width }}"
                                            height="{{ $person->photo->height }}"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-cover object-top transition-transform duration-700 ease-out group-hover:scale-105"
                                        >
                                    @else
                                        <span class="flex h-full items-center justify-center font-serif text-7xl text-muted" aria-hidden="true">{{ $person->initials() }}</span>
                                    @endif
                                </div>
                                <h4 class="mt-4 font-serif text-xl leading-tight text-ink group-hover:text-accent">{{ $person->name }}</h4>
                                <p class="mt-1 text-sm font-medium text-muted">{{ $person->position_title }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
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

                    var willOpen = panel.hasAttribute('hidden');

                    toggles.forEach(function (other) {
                        var otherPanel = section.querySelector('[data-trust-panel="' + other.getAttribute('data-trust-toggle') + '"]');
                        if (!otherPanel) { return; }
                        other.setAttribute('aria-expanded', 'false');
                        otherPanel.hidden = true;
                        otherPanel.classList.remove('is-open');
                    });

                    if (willOpen) {
                        toggle.setAttribute('aria-expanded', 'true');
                        panel.hidden = false;
                        panel.classList.add('is-open');
                    }
                });
            });
        })();
    </script>
</section>
