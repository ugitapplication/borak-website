<div class="site-container py-8 md:py-12" data-block-uuid="{{ $block->uuid }}">
    <blockquote class="max-w-3xl border-l-2 border-accent pl-6 md:pl-8">
        <p class="font-serif text-2xl leading-snug text-ink md:text-3xl">{{ $config['text'] }}</p>

        @if (filled($config['attribution'] ?? null))
            <footer class="mt-4 text-sm font-medium text-muted">
                @if (filled($config['cite_url'] ?? null))
                    <a href="{{ $config['cite_url'] }}" class="underline decoration-line underline-offset-4 transition-colors hover:text-accent">{{ $config['attribution'] }}</a>
                @else
                    {{ $config['attribution'] }}
                @endif
            </footer>
        @endif
    </blockquote>
</div>
