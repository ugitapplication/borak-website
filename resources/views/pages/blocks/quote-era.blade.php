{{--
    Quote + Who We Are — ERA (Phase 3).

    The founder's quote beside a short Who We Are introduction,
    linking to the About page. The quote is the ONLY verified company
    line: "Exceeding today's blueprint is our passion." (About page
    seed). The unverified "Do good and do well" line must never
    appear here — it is not in this file at all.

    The portrait is the block's image, else the Media Library image
    titled "Quote — Founder Portrait", else no portrait: the quote
    stands alone rather than showing a wrong face. The introduction
    is the About hero's verified description.
--}}
@php
    use App\Models\Media;

    $portraitMedia = null;

    if (filled($config['portrait_media_id'] ?? null)) {
        $portraitMedia = Media::query()
            ->whereKey((int) $config['portrait_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $portraitMedia ??= Media::query()
        ->where('title', 'Quote — Founder Portrait')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();
@endphp

<section id="quote-era-{{ $block->uuid }}" class="bg-era-navy text-on-dark" data-quote-era data-arch data-header-theme="dark" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container grid items-center gap-12 pt-16 pb-40 md:pt-24 md:pb-48 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-7" data-reveal>
            <p class="u-eyebrow u-eyebrow--on-dark">Who we are</p>
            <blockquote data-reveal="blur" class="mt-6 font-serif text-balance text-on-dark text-[1.9rem] leading-snug md:text-[2.4rem]">
                &ldquo;Exceeding today&rsquo;s blueprint is our passion.&rdquo;
            </blockquote>
            <p class="mt-6 text-sm font-semibold tracking-[0.14em] text-on-dark-muted uppercase">Mohd. Noor Ali — Founder &amp; Managing Director</p>
            <p class="mt-8 max-w-xl leading-relaxed text-on-dark/85">Setting trends, shaping new standards of lifestyle in real estate development in Bangladesh since 1991.</p>
            <a href="/about-us" class="link-line mt-6 inline-block text-[15px] font-medium text-on-dark">More about us</a>
        </div>

        @if ($portraitMedia !== null)
            <div class="lg:col-span-5" data-reveal>
                <figure class="overflow-hidden bg-white/5" data-parallax="0.04">
                    <x-ui.image :media="$portraitMedia" alt="Mohd. Noor Ali — Founder &amp; Managing Director" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 40vw" class="aspect-[4/5] w-full object-cover object-top" />
                </figure>
            </div>
        @endif
    </div>
</section>
