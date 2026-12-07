{{--
    Architecture — ERA pinned big type (Phase 4), CMS-driven and
    company-level.

    A 230vh pinned section: the word ARCHITECTURE at 13vw over a
    parallax photograph, then a quote and a "Book a call" button.
    The eyebrow and quote are CMS-driven fields on this block,
    falling back to the placeholder ERA copy when empty — that copy
    is the reference template's, adapted to Borak, and is a
    PLACEHOLDER until HASAN approves Borak's own wording. The
    attribution has NO fallback: it defaults to empty and renders
    nothing when empty. The old template attribution ("Panel of
    World-Renowned & National Architects") is unverified template
    wording and must never render by default — it appears only if
    an admin explicitly types Borak's real attribution into the
    field.

    Company-level: the section is about how Borak designs and
    builds. It names no specific project's architects and claims
    no specific panel.

    Photograph: Media Library image titled "Architecture — Photo",
    else the bundled Borak Biz Centre photograph.

    Motion: pure CSS sticky — the area is 230vh, the background
    stays sticky for the first 100vh of travel while the content
    scrolls over it, and the photograph parallaxes via the global
    [data-parallax] handler (desktop fine pointers only, off under
    prefers-reduced-motion). On mobile (≤1023px) and under
    prefers-reduced-motion the pin is off: the photograph is a
    static 60vh band and the content stacks beneath it. No JS is
    needed for this section to read. "Book a call" opens the
    book-a-call modal (Phase 5); its href stays as the no-JS
    fallback to the contact page.
--}}
@php
    use App\Models\Media;
    use App\Support\Blocks\Types\ArchitectureBlock;

    $photoMedia = Media::query()
        ->where('title', 'Architecture — Photo')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();

    // The eyebrow and quote are CMS-driven fields on this block,
    // falling back to the placeholder ERA copy when empty — never
    // hardcoded.
    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

    if ($eyebrow === '') {
        $eyebrow = ArchitectureBlock::defaultEyebrow();
    }

    $quote = trim((string) ($config['quote'] ?? ''));

    if ($quote === '') {
        $quote = ArchitectureBlock::defaultQuote();
    }

    // The attribution has NO fallback: it defaults to empty and
    // renders nothing when empty. The old template line ("Panel of
    // World-Renowned & National Architects") is unverified template
    // wording and must never render by default. One attribution
    // line per row; each renders as its own small caps line under
    // the quote.
    $attribution = trim((string) ($config['attribution'] ?? ''));
    $attributionLines = array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $attribution) ?: []),
        fn ($line): bool => $line !== '',
    ));
@endphp

<section id="architecture-{{ $block->uuid }}" class="architecture-era bg-era-navy text-on-dark" data-architecture data-arch data-header-theme="dark" data-block-uuid="{{ $block->uuid }}">
    <div class="architecture-era__area">
        <div class="architecture-era__bg overflow-hidden">
            @if ($photoMedia !== null)
                <x-ui.image :media="$photoMedia" alt="Borak Biz Centre — architecture" loading="lazy" decoding="async" sizes="100vw" data-parallax="0.08" />
            @else
                <img src="{{ asset('images/architecture-biz-centre.jpg') }}" width="1067" height="713" alt="Borak Biz Centre — architecture" loading="lazy" decoding="async" class="h-full w-full object-cover" data-parallax="0.08">
            @endif
            <div class="architecture-era__scrim" aria-hidden="true"></div>
        </div>
        <div class="site-container architecture-era__content">
            <h2 class="architecture-era__title font-serif font-normal text-on-dark" data-word-reveal aria-label="Architecture">
                <span class="word-mask"><span class="word-mask__inner" style="--word-delay: 0ms">ARCHITECTURE</span></span>
            </h2>
            <p class="u-eyebrow u-eyebrow--on-dark mt-8 text-center" data-reveal>{{ $eyebrow }}</p>
            <div class="architecture-era__quote">
                <div class="architecture-era__quote-c">
                    <span class="block h-0.5 w-16 bg-era-sky" aria-hidden="true"></span>
                    <p class="mt-7 font-serif text-2xl leading-snug text-on-dark md:text-3xl" data-reveal>{{ $quote }}</p>
                    @if ($attributionLines !== [])
                        <div class="mt-12" data-architecture-attribution data-reveal>
                            @foreach ($attributionLines as $index => $line)
                                <p class="u-eyebrow u-eyebrow--on-dark{{ $index > 0 ? ' mt-1' : '' }}">{{ $line }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="architecture-era__btn">
                    <a href="{{ route('contact') }}" class="architecture-era__book" data-book-call-open data-reveal>
                        <span class="architecture-era__book-fill" aria-hidden="true"></span>
                        <span class="architecture-era__book-label">
                            <span>Book a call now</span>
                            <span aria-hidden="true">Book a call now</span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
