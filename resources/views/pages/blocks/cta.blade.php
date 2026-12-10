@php
    use App\Models\Media;

    // Direct channels come from the same verified site settings the
    // footer uses; the panel shows only what is actually filled in —
    // no contact detail is ever invented here.
    $contact = app(\App\Support\Settings\SettingsService::class)->contact();
    $phone = $contact['phone'] ?? null;
    $email = $contact['email'] ?? null;
    $address = $contact['address'] ?? null;
    $hasDirectChannels = filled($phone) || filled($email);

    // ERA port, Phase 5: when the editor picks the book-a-call action,
    // the primary button opens the call-request modal instead of
    // navigating — the href stays as the no-JS fallback either way.
    $isBookCall = ($config['button_action'] ?? 'link') === 'book_a_call';
    $isBand = ($config['style'] ?? 'panel') === 'band';
    $background = $isBand && filled($config['background_media_id'] ?? null)
        ? Media::query()
            ->whereKey((int) $config['background_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first()
        : null;
    $hasSecondaryButton = filled($config['secondary_button_label'] ?? null) && filled($config['secondary_button_url'] ?? null);
@endphp

@if ($isBand)
    {{-- The full-width close for story pages: a photograph under a dark
         gradient, two buttons, nothing else. Compact by design — on a
         phone the whole band stays a single screenful, where the
         panel's stacked contact rows ran to two. --}}
    <section class="relative overflow-hidden bg-era-navy-deep text-on-dark" data-block-uuid="{{ $block->uuid }}">
        @if ($background !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$background"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-era-navy-deep via-era-navy-deep/80 to-era-navy-deep/35"></div>
                <div class="absolute inset-0 bg-era-navy-deep/25"></div>
            </div>
        @endif

        <div class="site-container relative">
            {{-- Clip-path reveal (ERA, Phase 5): the closing statement
                 uncurtains from the bottom as it enters the viewport;
                 the shared [data-reveal] rise is neutralised for this
                 element in motion.css so only the clip plays. --}}
            <div class="cta-era__clip max-w-2xl py-12 md:py-20 lg:py-24" data-reveal>
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-3 font-serif text-4xl leading-[1.08] font-normal text-balance sm:text-5xl lg:text-6xl">
                    {{ $config['heading'] }}@if (filled($config['heading_accent'] ?? null)) <em class="text-brand-300 italic">{{ $config['heading_accent'] }}</em>@endif
                </h2>

                @if (filled($config['description'] ?? null))
                    <p class="mt-4 max-w-xl text-base leading-7 text-on-dark-muted md:text-lg md:leading-8">
                        {{ $config['description'] }}
                    </p>
                @endif

                <div class="mt-7 flex flex-wrap items-center gap-3 md:mt-9">
                    <a href="{{ $config['button_url'] }}" class="cta-era__btn" @if ($isBookCall) data-book-call-open @endif>
                        <span class="cta-era__btn-fill" aria-hidden="true"></span>
                        <span class="cta-era__btn-label">
                            <span>{{ $config['button_label'] }}</span>
                            <span aria-hidden="true">{{ $config['button_label'] }}</span>
                        </span>
                    </a>

                    @if ($hasSecondaryButton)
                        <a href="{{ $config['secondary_button_url'] }}" class="cta-era__btn cta-era__btn--ghost-light">
                            <span class="cta-era__btn-fill" aria-hidden="true"></span>
                            <span class="cta-era__btn-label">
                                <span>{{ $config['secondary_button_label'] }}</span>
                                <span aria-hidden="true">{{ $config['secondary_button_label'] }}</span>
                            </span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@else
    <section class="site-container py-14 md:py-20" data-block-uuid="{{ $block->uuid }}">
        {{-- The homepage's closing chapter: a contained navy panel. A full
             band would merge into the navy footer directly below; the
             light gap keeps the panel a deliberate final statement. --}}
        <div class="cta-era__clip bg-era-navy-deep text-on-dark" data-reveal>
            <div class="px-6 py-12 md:px-12 md:py-16">
                <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-7">
                        @if (filled($config['eyebrow'] ?? null))
                            <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                        @endif

                        <h2 data-reveal="blur" class="mt-4 max-w-2xl font-serif text-display font-normal text-balance">
                            {{ $config['heading'] }}@if (filled($config['heading_accent'] ?? null)) <em class="text-brand-300 italic">{{ $config['heading_accent'] }}</em>@endif
                        </h2>

                        @if (filled($config['description'] ?? null))
                            <p class="mt-4 max-w-xl text-lg leading-8 text-on-dark-muted">
                                {{ $config['description'] }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-col items-start gap-7 lg:col-span-5 lg:items-end lg:justify-end lg:text-right">
                        <div class="flex flex-wrap gap-3 lg:justify-end">
                            {{-- D6 pill, same as the band variant above:
                                 one block, one button language. --}}
                            <a href="{{ $config['button_url'] }}" class="cta-era__btn" @if ($isBookCall) data-book-call-open @endif>
                                <span class="cta-era__btn-fill" aria-hidden="true"></span>
                                <span class="cta-era__btn-label">
                                    <span>{{ $config['button_label'] }}</span>
                                    <span aria-hidden="true">{{ $config['button_label'] }}</span>
                                </span>
                            </a>

                            @if ($hasSecondaryButton)
                                <a href="{{ $config['secondary_button_url'] }}" class="cta-era__btn cta-era__btn--ghost-light">
                                    <span class="cta-era__btn-fill" aria-hidden="true"></span>
                                    <span class="cta-era__btn-label">
                                        <span>{{ $config['secondary_button_label'] }}</span>
                                        <span aria-hidden="true">{{ $config['secondary_button_label'] }}</span>
                                    </span>
                                </a>
                            @endif
                        </div>

                        @if ($hasDirectChannels)
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Or reach us directly</p>
                                <ul class="mt-3 space-y-1.5 text-lg">
                                    @if (filled($phone))
                                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $phone }}</a></li>
                                    @endif
                                    @if (filled($email))
                                        <li><a href="mailto:{{ $email }}" class="underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $email }}</a></li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                @if (filled($address))
                    <div class="mt-12 flex flex-col gap-2 border-t border-white/15 pt-6 sm:flex-row sm:items-baseline sm:justify-between">
                        <p class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Head office</p>
                        <address class="text-[15px] leading-6 text-on-dark/85 not-italic">{{ $address }}</address>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif

