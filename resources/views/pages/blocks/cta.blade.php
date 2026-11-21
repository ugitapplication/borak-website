<section class="site-container py-14 md:py-20" data-block-uuid="{{ $block->uuid }}">
    <div class="flex flex-col items-center gap-6 border border-line bg-surface-subtle px-6 py-14 text-center md:px-16">
        <h2 class="max-w-3xl font-serif text-display font-normal text-balance text-ink">
            {{ $config['heading'] }}
        </h2>

        @if (filled($config['description'] ?? null))
            <p class="max-w-2xl text-lg leading-7 text-muted">
                {{ $config['description'] }}
            </p>
        @endif

        <div class="mt-2">
            <x-ui.button :href="$config['button_url']" variant="primary" size="lg">
                {{ $config['button_label'] }}
            </x-ui.button>
        </div>
    </div>
</section>
