<div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}{{ ! empty($config['drop_cap']) ? ' prose--dropcap' : '' }}">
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
