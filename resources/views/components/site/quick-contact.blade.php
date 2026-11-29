@props([
    'phoneHref' => null,
    'whatsappUrl' => null,
    'enquire' => true,
])

{{-- The channels stay one tap away however far the visitor
     scrolls: a small floating rail at the screen's edge — call,
     WhatsApp and the form — instead of a bar eating the page's
     bottom. Each button names itself on hover and to assistive
     technology; the icons are the site's outline style. --}}
<div class="fixed right-4 bottom-20 z-30 flex flex-col gap-2.5 lg:right-6 lg:bottom-8" role="navigation" aria-label="Quick contact">
    @if (filled($phoneHref))
        <a href="tel:{{ $phoneHref }}" class="group relative grid size-11 place-items-center rounded-full bg-brand-500 text-white shadow-lg ring-1 ring-black/10 transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Call us">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
            <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">Call us</span>
        </a>
    @endif

    @if (filled($whatsappUrl))
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="group relative grid size-11 place-items-center rounded-full bg-[#25d366] text-white shadow-lg ring-1 ring-black/10 transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Chat on WhatsApp">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
            <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">WhatsApp</span>
        </a>
    @endif

    @if ($enquire)
        <a href="#enquire" class="group relative grid size-11 place-items-center rounded-full bg-surface-dark text-on-dark shadow-lg ring-1 ring-white/20 transition-colors hover:bg-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent" aria-label="Send an enquiry">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
            <span class="pointer-events-none absolute right-full mr-3 hidden rounded bg-ink px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 lg:block">Send an enquiry</span>
        </a>
    @endif
</div>
