{{--
    Leader message — one leader's complete first-person message, read
    on the page itself (the About page pattern): portrait, pull-quote
    and the full text, closed by a letter-style sign-off.

    Everything personal comes from the People record — the block only
    chooses who and which side the portrait sits on. A person who is
    unpublished, missing, or has no message written yet renders
    nothing: the page never promises a message that is not there.
--}}
@php
    use App\Models\Person;

    $person = null;

    if (filled($config['person_id'] ?? null)) {
        $person = Person::query()
            ->published()
            ->with('photo')
            ->find((int) $config['person_id']);
    }

    $hasMessage = $person !== null && filled($person->message);
    $photoUrl = $hasMessage ? $person->photoUrl('medium') : null;
    $photoRight = ($config['photo_side'] ?? 'left') === 'right';
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
    $companyName = app(\App\Support\Settings\SettingsService::class)->companyName();
@endphp

@if ($hasMessage)
    <section @if ($anchor !== null) id="{{ $anchor }}" @endif class="bg-surface text-ink" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-16">
                @if ($photoUrl !== null)
                    <div class="lg:col-span-5 {{ $photoRight ? 'lg:order-2' : 'lg:order-1' }}" data-reveal>
                        <figure class="media-frame">
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ $person->photoAltText() }}"
                                @if ($person->photo?->width) width="{{ $person->photo->width }}" @endif
                                @if ($person->photo?->height) height="{{ $person->photo->height }}" @endif
                                class="aspect-[4/5] w-full object-cover"
                                loading="lazy"
                                decoding="async"
                            >
                        </figure>
                    </div>
                @endif

                <div class="{{ $photoUrl !== null ? 'lg:col-span-7' : 'lg:col-span-12 max-w-3xl' }} {{ $photoRight ? 'lg:order-1' : 'lg:order-2' }}" data-reveal>
                    <p class="u-eyebrow">Message from the {{ $person->position_title }}</p>

                    <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">
                        {{ $person->name }}
                    </h2>

                    @if (filled($person->quote))
                        <blockquote class="mt-8 border-l-2 border-brand-500 pl-6 font-serif text-2xl leading-snug text-ink md:text-[1.75rem]">
                            {{ $person->quote }}
                        </blockquote>
                    @endif

                    <div class="mt-8 space-y-5 text-lg leading-8 text-ink-soft">
                        @foreach ($person->messageParagraphs() as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>

                    <p class="mt-10">
                        <span class="block font-serif text-xl text-ink">{{ $person->name }}</span>
                        <span class="mt-1 block text-sm tracking-wide text-muted">{{ $person->position_title }}, {{ $companyName }}</span>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endif
