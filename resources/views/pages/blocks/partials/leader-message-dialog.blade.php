{{--
    Shared leader-message dialog — the full-screen reading overlay
    in the menu overlay's navy, clip-revealed from the top.

    One native <dialog class="leader-dialog">: a sticky bar (name,
    position, Close), then the letter — centred portrait, eyebrow,
    pull-quote, the full message, a sign-off, and a "Close message"
    button. Escape, the backdrop and both Close buttons close it,
    and closing plays the reveal in reverse (see the script below
    and the .leader-dialog rules in motion.css). While the dialog
    is open Lenis is stopped (window.__lenis?.stop()), exactly like
    the menu overlay and the book-a-call modal, so a wheel over the
    letter scrolls the dialog instead of the page underneath; every
    close path restarts it.

    Used by the leadership grid (one dialog per leader with a
    message) and by the Trust leader ("View full message"). The
    dialog's wiring travels with it, so neither blade needs its own
    copy of the script and app.js stays out of it.

    Parameters (all required unless noted):
    - string $dialogId: the dialog's id, also the value of the
      trigger's data-message-open.
    - string $titleId: id of the sticky-bar name (aria-labelledby).
    - ?string $photoUrl: the leader's photo, null for initials.
    - string $photoAlt: alt text for the photo.
    - string $initials: shown when there is no photo.
    - string $name, string $positionTitle.
    - ?string $quote: the pull-quote; the blockquote renders only
      when it is filled.
    - string $messageHtml: the full message as safe HTML.
--}}
<dialog
    id="{{ $dialogId }}"
    class="leader-dialog"
    data-lenis-prevent
    aria-labelledby="{{ $titleId }}"
>
    {{-- The bar sticks while the letter scrolls beneath it: the way
         out — and whose message this is — never scrolls out of
         reach. --}}
    <div class="sticky top-0 z-10 bg-surface-dark/95 backdrop-blur-sm">
        <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-between px-5 md:h-20 md:px-10 xl:px-14">
            <div>
                <p id="{{ $titleId }}" class="font-serif text-lg leading-tight text-on-dark">{{ $name }}</p>
                <p class="text-[13px] text-on-dark-muted">{{ $positionTitle }}</p>
            </div>
            <button type="button" class="group flex cursor-pointer items-center gap-3 text-on-dark" aria-label="Close message" data-message-close>
                <span class="hidden text-[11px] font-semibold tracking-[0.22em] uppercase sm:block">Close</span>
                <span class="flex h-11 w-11 items-center justify-center rounded-full border border-white/25 transition-colors group-hover:bg-white/10">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </span>
            </button>
        </div>
    </div>

    <div class="mx-auto w-full max-w-[1440px] px-5 md:px-10 xl:px-14">
        <div class="mx-auto w-full max-w-3xl py-12 md:py-16">
            {{-- The portrait stands at the head of the letter, centred
                 and large — a thumbnail in the bar above read as an
                 avatar, not as the author of a formal message. --}}
            <div class="leader-dialog__item mx-auto aspect-[4/5] w-48 overflow-hidden bg-white/5 md:w-56" style="--leader-delay: 120ms">
                @if ($photoUrl !== null)
                    <img src="{{ $photoUrl }}" alt="{{ $photoAlt }}" class="h-full w-full object-cover object-top" loading="lazy" decoding="async">
                @else
                    <span class="flex h-full items-center justify-center font-serif text-6xl text-on-dark-muted" aria-hidden="true">{{ $initials }}</span>
                @endif
            </div>

            <p class="u-eyebrow u-eyebrow--on-dark leader-dialog__item mt-10 text-center" style="--leader-delay: 200ms">Message from the {{ $positionTitle }}</p>

            @if (filled($quote))
                <blockquote class="leader-dialog__item mt-6 text-center font-serif text-[2rem] leading-snug text-balance text-on-dark md:text-[2.5rem]" style="--leader-delay: 280ms">
                    &ldquo;{{ $quote }}&rdquo;
                </blockquote>
            @endif

            <div class="leader-dialog__item mt-8 space-y-4 leading-[1.85] text-on-dark/85" style="--leader-delay: 360ms">
                {!! $messageHtml !!}
            </div>

            <div class="leader-dialog__item mt-10 border-t border-white/15 pt-6 text-center" style="--leader-delay: 440ms">
                <p class="font-serif text-xl text-on-dark">{{ $name }}</p>
                <p class="mt-1 text-sm text-on-dark-muted">{{ $positionTitle }}</p>
            </div>

            {{-- A reader who finishes the letter finds the way out
                 where the reading ends. --}}
            <div class="leader-dialog__item mt-10 text-center" style="--leader-delay: 500ms">
                <button type="button" class="cursor-pointer border border-white/25 px-7 py-3 text-[12px] font-semibold tracking-[0.22em] text-on-dark uppercase transition-colors hover:bg-white/10" data-message-close>
                    Close message
                </button>
            </div>
        </div>
    </div>
</dialog>

<script>
    (function () {
        var dialog = document.getElementById('{{ $dialogId }}');
        if (!dialog) { return; }

        // The trigger lives wherever the dialog is used (the
        // leadership grid's "Read the message", the Trust leader's
        // "View full message"); it opens this dialog by id.
        document.querySelectorAll('[data-message-open="{{ $dialogId }}"]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                    // Lenis smooth-scrolls the page by hijacking wheel
                    // events: stop it while the dialog is open, or a
                    // wheel over the letter scrolls the page underneath
                    // instead of the dialog. window.__lenis is null
                    // under reduced motion, where there is no Lenis.
                    window.__lenis?.stop();
                }
            });
        });

        var closing = false;

        // Closing plays the reveal in reverse before the dialog
        // actually closes, so leaving never snaps.
        function closeDialog() {
            if (closing) { return; }
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                dialog.close();
                window.__lenis?.start();
                return;
            }
            closing = true;
            dialog.classList.add('is-closing');
            var finished = false;
            function finish() {
                if (finished) { return; }
                finished = true;
                dialog.classList.remove('is-closing');
                closing = false;
                dialog.close();
                // Restarted exactly when the dialog closes, on every
                // close path (both Close buttons, Escape, backdrop) —
                // a stuck-stopped Lenis would freeze the whole page's
                // scrolling. finish() is guaranteed by the timeout
                // below, so the restart cannot be skipped.
                window.__lenis?.start();
            }
            dialog.addEventListener('animationend', function (event) {
                if (event.target === dialog) { finish(); }
            }, { once: true });
            window.setTimeout(finish, 560);
        }

        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeDialog();
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) { closeDialog(); }
        });
        dialog.querySelectorAll('[data-message-close]').forEach(function (button) {
            button.addEventListener('click', closeDialog);
        });
    })();
</script>
