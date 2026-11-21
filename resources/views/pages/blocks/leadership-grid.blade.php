@php
    use App\Enums\LeadershipType;
    use App\Models\Person;

    $query = Person::query()->published()->ordered()->with('photo');
    $type = (string) ($config['type'] ?? 'all');

    if ($type !== 'all' && in_array($type, LeadershipType::values(), true)) {
        $query->where('leadership_type', $type);
    }

    $people = $query->limit(max(1, min(12, (int) $config['limit'])))->get();
@endphp

@if ($people->isNotEmpty())
    <section class="site-container py-16 md:py-24" data-block-uuid="{{ $block->uuid }}">
        <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
            <div class="max-w-2xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink">
                    {{ $config['heading'] }}
                </h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-4 text-lede leading-relaxed text-muted">{{ $config['intro'] }}</p>
                @endif
            </div>

            @if (($config['show_link'] ?? true) && Route::has('company.leadership'))
                <a class="link-arrow shrink-0" href="{{ route('company.leadership') }}">
                    View leadership
                </a>
            @endif
        </div>

        <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($people as $person)
                @include('company.partials.person-card', ['person' => $person])
            @endforeach
        </div>
    </section>
@endif
