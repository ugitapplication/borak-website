@php
    use App\Enums\ProjectStatus;
    use App\Enums\PublicationStatus;
    use App\Models\Media;
    use App\Models\Project;

    $align = ($config['align'] ?? 'left') === 'center' ? 'center' : 'left';
    $centered = $align === 'center';
    $hasBackground = filled($config['background_media_id'] ?? null);
    $background = null;

    if ($hasBackground) {
        $background = Media::query()
            ->whereKey((int) $config['background_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $onImage = $background !== null;

    /*
     * Direction B — "One statement, one photograph": the hero is always
     * a full-viewport dark stage. A photograph makes it photographic;
     * without one the tower mark and the statement carry it, so the hero
     * never collapses to a flat light text band.
     *
     * The headline keeps the reference shape — the first word on its own
     * line, the rest on the second, with the word "for" in light italic —
     * but every word now rises from behind its own mask (the shared
     * data-word-reveal system), staggered 70ms apart.
     */
    $heading = trim((string) ($config['heading'] ?? ''));
    $headingWords = preg_split('/\s+/', $heading, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $headingFirst = $headingWords[0] ?? '';
    $headingRest = array_slice($headingWords, 1);

    /*
     * The now-selling card is data-driven: it only renders for a project
     * that is published and ongoing. Anything else (draft, completed, or
     * no selection) hides the card entirely.
     */
    $spotlight = null;
    $spotlightCover = null;

    if (filled($config['spotlight_project_id'] ?? null)) {
        $spotlight = Project::query()
            ->whereKey((int) $config['spotlight_project_id'])
            ->where('publication_status', PublicationStatus::Published)
            ->where('project_status', ProjectStatus::Ongoing)
            ->first();

        $spotlightCover = $spotlight?->coverReference?->media;
    }

    $spotlightLocation = $spotlight !== null
        ? collect([$spotlight->area, $spotlight->city])->filter()->implode(', ')
        : null;

    $hasPrimaryCta = filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null);
    $hasSecondaryCta = filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_url'] ?? null);
@endphp

<section class="hero-viewport grain relative min-h-[100svh] overflow-hidden bg-surface-dark text-on-dark" data-hero data-block-uuid="{{ $block->uuid }}">
    @if ($onImage)
        <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-ui.image
                :media="$background"
                alt=""
                loading="eager"
                fetchpriority="high"
                sizes="100vw"
                data-hero-photo
                class="hero-photo absolute inset-0 h-full w-full object-cover object-[60%_50%]"
            />
        </div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-surface-dark via-surface-dark/35 to-surface-dark/25"></div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-surface-dark/50 via-transparent to-transparent"></div>
    @endif

    <div data-hero-content class="hero-viewport-inner relative mx-auto flex min-h-[100svh] max-w-[1440px] flex-col justify-end px-5 pb-20 pt-28 md:px-10 md:pb-24 xl:px-14 {{ $centered ? 'items-center text-center' : '' }}">
        <div class="grid w-full gap-10 {{ $centered ? 'lg:grid-cols-1 lg:justify-items-center' : 'lg:grid-cols-12 lg:items-end' }}">
            <div class="{{ $centered ? 'flex max-w-3xl flex-col items-center' : 'lg:col-span-8' }}">
                <div class="hero-tower-mark mb-6 text-on-dark" aria-hidden="true">
                    @include('pages.blocks.partials.hero-tower')
                </div>

                @if (filled($config['eyebrow'] ?? null))
                    <p class="animate-rise text-[10.5px] font-semibold uppercase tracking-[0.28em] [animation-delay:200ms] text-on-dark/70">{{ $config['eyebrow'] }}</p>
                @endif

                <h1 class="mt-5 font-serif text-[clamp(3.75rem,9vw,8rem)] leading-[0.95] tracking-[-0.015em]" data-word-reveal><span class="block">@foreach ([$headingFirst] as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: 340ms">{{ $word }}</span></span>@endforeach</span> @if ($headingRest !== [])<span class="block">@foreach ($headingRest as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 410 + $loop->index * 70 }}ms">@if (mb_strtolower($word) === 'for')<em class="font-light italic text-brand-300">{{ $word }}</em>@else{{ $word }}@endif</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span>@endif</h1>

                @if (filled($config['description'] ?? null))
                    <p class="mt-6 max-w-md animate-rise text-[15px] leading-relaxed [animation-delay:700ms] md:text-base text-on-dark/70">
                        {{ $config['description'] }}
                    </p>
                @endif

                @if ($hasPrimaryCta || $hasSecondaryCta)
                    <div class="mt-8 flex animate-rise flex-wrap items-center gap-x-8 gap-y-4 [animation-delay:850ms] {{ $centered ? 'justify-center' : '' }}">
                        @if ($hasPrimaryCta)
                            <x-ui.button :href="$config['cta_url']" variant="light" size="lg">
                                {{ $config['cta_label'] }}
                            </x-ui.button>
                        @endif

                        @if ($hasSecondaryCta)
                            <a href="{{ $config['secondary_cta_url'] }}" class="link-line text-[15px] font-medium text-on-dark">{{ $config['secondary_cta_label'] }}</a>
                        @endif
                    </div>
                @endif

                <p class="hero-scroll-cue mt-10 flex animate-rise items-center gap-3 text-[10.5px] font-semibold uppercase tracking-[0.28em] text-on-dark/60 [animation-delay:1100ms] {{ $centered ? 'justify-center' : '' }}" aria-hidden="true">
                    <span class="hero-scroll-cue__line animate-scrollhint block h-8 w-px bg-on-dark/60"></span>
                    Scroll
                </p>
            </div>

            @if ($spotlight !== null)
                <div class="animate-rise [animation-delay:1000ms] {{ $centered ? 'flex justify-center' : 'lg:col-span-4 lg:flex lg:justify-end' }}">
                    <a
                        href="{{ route('projects.show', ['slug' => $spotlight->slug]) }}"
                        class="group flex w-full max-w-sm items-center gap-4 rounded-2xl bg-white/10 p-3 pr-5 ring-1 ring-white/15 backdrop-blur-xl transition-colors duration-300 hover:bg-white/15"
                    >
                        <span class="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-surface-dark">
                            @if ($spotlightCover !== null)
                                <x-ui.image :media="$spotlightCover" alt="" sizes="64px" class="h-full w-full object-cover" />
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-[9.5px] font-semibold uppercase tracking-[0.24em] text-brand-300">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-brand-300"></span>
                                Now selling
                            </span>
                            <span class="mt-1 block font-serif text-[1.35rem] leading-tight">{{ $spotlight->name }}</span>
                            @if (filled($spotlightLocation))
                                <span class="block truncate text-xs text-on-dark/60">{{ $spotlightLocation }}</span>
                            @endif
                        </span>
                        <svg class="shrink-0 transition-transform duration-500 ease-out-expo group-hover:-translate-y-0.5 group-hover:translate-x-0.5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M7 17 17 7M8 7h9v9" />
                        </svg>
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
