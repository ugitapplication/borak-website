<div class="site-container py-6 md:py-8" data-block-uuid="{{ $block->uuid }}">
    @if (($config['style'] ?? 'bullet') === 'number')
        <ol class="max-w-3xl list-decimal space-y-2 pl-6 text-base leading-7 text-ink marker:text-muted">
            @foreach ($config['items'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ol>
    @elseif (($config['style'] ?? 'bullet') === 'check')
        <ul class="max-w-3xl space-y-2 text-base leading-7 text-ink">
            @foreach ($config['items'] as $item)
                <li class="flex items-start gap-3">
                    <svg class="mt-1.5 h-4 w-4 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                    <span>{{ $item }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <ul class="max-w-3xl list-disc space-y-2 pl-6 text-base leading-7 text-ink marker:text-muted">
            @foreach ($config['items'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    @endif
</div>
