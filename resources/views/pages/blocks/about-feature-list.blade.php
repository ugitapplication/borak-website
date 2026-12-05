{{--
    About — ERA feature list. The About page's principle panels.

    Two renderings, chosen by `tone` — never a scroll stage, the About
    page is editorial and calm, so every item is always visible:
    - dark: the Our Values band — a deep navy chapter, numbered panels
      01–07 in three columns, rising in sequence.
    - default: Vision and Mission — two parallel statements as calm
      light panels, headings mask-rising, copy staggering in.

    Item photographs (Vision/Mission panels may carry one) render above
    the title; an item without one is a text card, never an empty box.
--}}
@php
    use App\Models\Media;

    $items = collect((array) ($config['items'] ?? []))
        ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
        ->map(function (array $item) {
            $media = null;

            if (filled($item['image_media_id'] ?? null)) {
                $media = Media::query()
                    ->whereKey((int) $item['image_media_id'])
                    ->where('category', Media::CATEGORY_IMAGE)
                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                    ->first();
            }

            $item['media'] = $media;
            $item['has_link'] = filled($item['link_label'] ?? null) && filled($item['link_url'] ?? null);

            return $item;
        })
        ->values();

    $count = $items->count();
    $isDark = ($config['tone'] ?? 'default') === 'dark';
    $columns = (int) ($config['columns'] ?? 3);
    $gridClass = $count === 2 ? 'md:grid-cols-2' : ($columns === 2 ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3');
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
@endphp

@if ($count > 0)
    <section @if ($anchor !== null) id="{{ $anchor }}" @endif class="{{ $isDark ? 'bg-surface-dark text-on-dark' : 'bg-surface' }}" data-header-theme="{{ $isDark ? 'dark' : 'light' }}" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow{{ $isDark ? ' u-eyebrow--on-dark' : '' }}" data-reveal>{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance {{ $isDark ? 'text-on-dark' : 'text-ink' }}">{{ $config['heading'] }}</h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-6 max-w-2xl text-base leading-relaxed {{ $isDark ? 'text-on-dark-muted' : 'text-muted' }}" data-reveal style="--reveal-delay: 140ms">{{ $config['intro'] }}</p>
                @endif
            </div>

            <div class="mt-12 grid gap-x-10 gap-y-12 md:mt-16 {{ $gridClass }}">
                @foreach ($items as $item)
                    <article class="min-w-0" data-reveal style="--reveal-delay: {{ min($loop->index, 6) * 100 }}ms">
                        @if ($isDark)
                            <p class="font-serif text-4xl leading-none text-brand-300 md:text-5xl" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</p>
                        @endif

                        @if ($item['media'])
                            <div class="mt-5 aspect-[16/10] overflow-hidden {{ $isDark ? 'bg-white/5' : 'bg-surface-subtle' }}">
                                <x-ui.image :media="$item['media']" :alt="$item['media']->displayAlt() ?? ''" sizes="(max-width: 1024px) 100vw, 50vw" class="h-full w-full object-cover" />
                            </div>
                        @elseif ($isDark)
                            <div class="mt-5 border-t-2 border-brand-300 pt-5"></div>
                        @else
                            <div class="mt-5 border-t-2 border-line pt-5"></div>
                        @endif

                        <h3 class="mt-5 font-serif text-[1.45rem] leading-snug {{ $isDark ? 'text-on-dark' : 'text-ink' }}">{{ $item['title'] }}</h3>

                        @if (filled($item['description'] ?? null))
                            <p class="mt-3 text-[15px] leading-relaxed {{ $isDark ? 'text-on-dark-muted' : 'text-muted' }}">{{ $item['description'] }}</p>
                        @endif

                        @if ($item['has_link'])
                            <a href="{{ $item['link_url'] }}" class="link-line cta-arrow mt-4 text-[15px] font-medium {{ $isDark ? 'text-on-dark' : 'text-ink' }}">
                                {{ $item['link_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
