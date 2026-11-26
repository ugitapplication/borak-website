@php
    // Direct channels come from the same verified site settings the
    // footer uses; the panel shows only what is actually filled in —
    // no contact detail is ever invented here.
    $contact = app(\App\Support\Settings\SettingsService::class)->contact();
    $phone = $contact['phone'] ?? null;
    $email = $contact['email'] ?? null;
    $address = $contact['address'] ?? null;
    $hasDirectChannels = filled($phone) || filled($email);
@endphp

<section class="site-container py-14 md:py-20" data-block-uuid="{{ $block->uuid }}">
    {{-- The homepage's closing chapter: a contained navy panel. A full
         band would merge into the navy footer directly below; the
         light gap keeps the panel a deliberate final statement. --}}
    <div class="bg-surface-dark text-on-dark" data-reveal>
        <div class="px-6 py-12 md:px-12 md:py-16">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-7">
                    @if (filled($config['eyebrow'] ?? null))
                        <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                    @endif

                    <h2 class="mt-4 max-w-2xl font-serif text-display font-normal text-balance">
                        {{ $config['heading'] }}
                    </h2>

                    @if (filled($config['description'] ?? null))
                        <p class="mt-4 max-w-xl text-lg leading-8 text-on-dark-muted">
                            {{ $config['description'] }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-col items-start gap-7 lg:col-span-5 lg:items-end lg:justify-end lg:text-right">
                    <x-ui.button :href="$config['button_url']" variant="light" size="lg">
                        {{ $config['button_label'] }}
                    </x-ui.button>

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
