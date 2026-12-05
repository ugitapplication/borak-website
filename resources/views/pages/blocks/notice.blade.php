{{--
    Investor notice — a slim strip, not a section: one line of CMS
    content (eyebrow + body) and an optional small button, sitting
    directly above the Final CTA. The strip never invents content:
    it renders only what the editor typed. (Phase 5 restyle — the
    old bordered panel read as a second CTA.)
--}}
@php
    $tone = $config['tone'] ?? 'brand';
    $dark = $tone === 'dark';
    $sectionClasses = match ($tone) {
        'info' => 'border-info/25 bg-info/5 text-ink',
        'dark' => 'border-white/15 bg-surface-dark text-on-dark',
        default => 'border-line bg-surface text-ink',
    };
@endphp

<section
    class="notice-era border-y {{ $sectionClasses }}"
    data-block-uuid="{{ $block->uuid }}"
>
    <div class="site-container flex flex-col gap-3 py-5 md:flex-row md:items-center md:justify-between md:gap-8">
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            @if (filled($config['eyebrow'] ?? null))
                <p class="{{ $dark ? 'u-eyebrow u-eyebrow--on-dark' : 'u-eyebrow' }}">{{ $config['eyebrow'] }}</p>
            @endif

            <p class="font-serif text-lg leading-snug md:text-xl">
                {{ $config['body'] }}
            </p>
        </div>

        @if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
            <x-ui.button :href="$config['cta_url']" variant="{{ $dark ? 'outline-light' : 'outline' }}" size="sm" class="shrink-0">
                {{ $config['cta_label'] }}
            </x-ui.button>
        @endif
    </div>
</section>
