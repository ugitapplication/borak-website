@if (filled($config['eyebrow'] ?? null))
    <p class="u-eyebrow{{ $onDark ? ' u-eyebrow--on-dark' : '' }}">{{ $config['eyebrow'] }}</p>
@endif

<h2 class="mt-4 font-serif text-display font-normal text-balance {{ $onDark ? 'text-on-dark' : 'text-ink' }}">
    {{ $config['heading'] }}
</h2>

<div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}">
    {!! $body !!}
</div>

@if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
    <div class="mt-8">
        <x-ui.button
            :href="$config['cta_url']"
            variant="{{ $onDark ? 'primary' : 'outline' }}"
            size="md"
        >
            {{ $config['cta_label'] }}
        </x-ui.button>
    </div>
@endif
