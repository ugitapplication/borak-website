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
     * The headline is set on two lines like the reference design: the first
     * word on its own line, the rest on the second, with the word "for"
     * in light italic. Any headline degrades gracefully to this shape.
     */
    $heading = trim((string) ($config['heading'] ?? ''));
    $headingWords = preg_split('/\s+/', $heading, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $headingFirst = $headingWords[0] ?? '';
    $headingRest = array_slice($headingWords, 1);
    $headingRestHtml = implode(' ', array_map(
        static fn (string $word): string => mb_strtolower($word) === 'for'
            ? '<em class="font-light italic '.($onImage ? 'text-on-dark/85' : 'text-brass-600').'">'.e($word).'</em>'
            : e($word),
        $headingRest,
    ));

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

<section class="grain relative {{ $onImage ? 'min-h-[100svh] overflow-hidden bg-surface-dark text-on-dark' : 'border-b border-line bg-surface-subtle text-ink' }}" data-block-uuid="{{ $block->uuid }}">
    @if ($onImage)
        <x-ui.image
            :media="$background"
            alt=""
            loading="eager"
            fetchpriority="high"
            sizes="100vw"
            class="hero-kenburns absolute inset-0 h-full w-full object-cover object-[60%_50%]"
        />
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-surface-dark via-surface-dark/35 to-surface-dark/25"></div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-surface-dark/50 via-transparent to-transparent"></div>
    @endif

    <div class="relative mx-auto flex {{ $onImage ? 'min-h-[100svh] max-w-[1440px] flex-col justify-end px-5 pb-12 pt-28 md:px-10 md:pb-16 xl:px-14' : 'site-container flex-col gap-6 py-20 md:py-28' }} {{ $centered ? 'items-center text-center' : '' }}">
        <div class="grid w-full gap-10 {{ $centered ? 'lg:grid-cols-1 lg:justify-items-center' : 'lg:grid-cols-12 lg:items-end' }}">
            <div class="{{ $centered ? 'flex max-w-3xl flex-col items-center' : 'lg:col-span-8' }}">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="animate-rise text-[10.5px] font-semibold uppercase tracking-[0.28em] [animation-delay:200ms] {{ $onImage ? 'text-on-dark/70' : 'text-muted' }}">{{ $config['eyebrow'] }}</p>
                @endif

                <h1 class="mt-5 font-serif text-[clamp(3.75rem,9vw,8rem)] leading-[0.95] tracking-[-0.015em]"><span class="block animate-rise [animation-delay:340ms]">{{ $headingFirst }}</span> @if ($headingRestHtml !== '')<span class="block animate-rise [animation-delay:440ms]">{!! $headingRestHtml !!}</span>@endif</h1>

                @if (filled($config['description'] ?? null))
                    <p class="mt-6 max-w-md animate-rise text-[15px] leading-relaxed [animation-delay:600ms] md:text-base {{ $onImage ? 'text-on-dark/70' : 'text-muted' }}">
                        {{ $config['description'] }}
                    </p>
                @endif

                @if ($hasPrimaryCta || $hasSecondaryCta)
                    <div class="mt-8 flex animate-rise flex-wrap items-center gap-x-8 gap-y-4 [animation-delay:720ms] {{ $centered ? 'justify-center' : '' }}">
                        @if ($hasPrimaryCta)
                            <x-ui.button :href="$config['cta_url']" :variant="$onImage ? 'light' : 'primary'" size="lg">
                                {{ $config['cta_label'] }}
                            </x-ui.button>
                        @endif

                        @if ($hasSecondaryCta)
                            <a href="{{ $config['secondary_cta_url'] }}" class="link-line text-[15px] font-medium {{ $onImage ? 'text-on-dark' : 'text-ink' }}">{{ $config['secondary_cta_label'] }}</a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($spotlight !== null)
                <div class="animate-rise [animation-delay:900ms] {{ $centered ? 'flex justify-center' : 'lg:col-span-4 lg:flex lg:justify-end' }}">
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
                            <span class="flex items-center gap-2 text-[9.5px] font-semibold uppercase tracking-[0.24em] text-brass-300">
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-brass-300"></span>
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

    @if ($onImage)
        <div class="absolute bottom-6 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-3 lg:flex" aria-hidden="true">
            <span class="text-[9px] uppercase tracking-[0.3em] text-on-dark/50">Scroll</span>
            <span class="block h-12 w-px overflow-hidden bg-white/15">
                <span class="animate-scrollhint block h-full w-full bg-white/80"></span>
            </span>
        </div>
    @endif
</section>
