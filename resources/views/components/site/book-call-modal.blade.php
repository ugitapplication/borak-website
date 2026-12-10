{{--
    Book-a-call modal (ERA port, Phase 5).

    A real form, not the reference template's fake submit: it posts to
    the shared enquiries endpoint with purpose=call and shows its own
    success state on the JSON answer — no page reload. Every "Book a
    call" entry on the site opens this modal through [data-book-call-open];
    without JavaScript those links still go to /contact (their href is
    the fallback), and this modal stays hidden (the `hidden` attribute
    is only removed by JS).

    Tilted entry like the reference (-2deg settling to 0); Escape and
    the backdrop close it; Lenis stops while it is open, like the menu
    overlay. Reduced motion: the tilt is scoped to no-preference in
    motion.css, so the panel simply appears.
--}}
<div
    id="book-call-modal"
    class="book-call"
    data-lenis-prevent
    data-book-call-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="book-call-title"
    aria-hidden="true"
    hidden
>
    <div class="book-call__backdrop" data-book-call-close aria-hidden="true"></div>

    <div class="book-call__panel" role="document">
        <button type="button" class="book-call__close" data-book-call-close aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>

        <div data-book-call-form-wrap>
            <p class="u-eyebrow">Book a call</p>

            <h2 id="book-call-title" class="mt-3 font-serif text-3xl leading-tight text-balance md:text-4xl">
                Speak with the company
            </h2>

            <p class="mt-3 text-[15px] leading-6 text-ink-muted">
                Leave your number and the Borak team will call you back to talk about your home.
            </p>

            <form class="mt-6 space-y-4" data-book-call-form action="{{ route('enquiries.store') }}" method="POST">
                @csrf

                <input type="hidden" name="purpose" value="call">
                <input type="hidden" name="source_page" value="{{ url()->current() }}">

                <div>
                    <label class="book-call__label" for="book-call-name">Your name</label>
                    <input class="book-call__input" id="book-call-name" type="text" name="name" required maxlength="100" autocomplete="name">
                </div>

                <div>
                    <label class="book-call__label" for="book-call-phone">Phone</label>
                    <input class="book-call__input" id="book-call-phone" type="tel" name="phone" required maxlength="30" autocomplete="tel">
                </div>

                <div>
                    <label class="book-call__label" for="book-call-email">Email <span class="text-ink-muted">(optional)</span></label>
                    <input class="book-call__input" id="book-call-email" type="email" name="email" maxlength="255" autocomplete="email">
                </div>

                <div>
                    <label class="book-call__label" for="book-call-message">What should we talk about?</label>
                    <textarea class="book-call__input" id="book-call-message" name="message" rows="3" required maxlength="2000"></textarea>
                </div>

                {{-- Honeypot: a real visitor never fills this in. --}}
                <div class="sr-only" aria-hidden="true">
                    <label for="book-call-website">Leave this empty</label>
                    <input id="book-call-website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <label class="book-call__consent">
                    <input type="checkbox" name="consent" value="1" required>
                    <span>I agree to be contacted about this enquiry.</span>
                </label>

                <p class="book-call__error" data-book-call-errors role="alert" hidden></p>

                <button type="submit" class="contact-era__btn w-full" data-book-call-submit>
                    <span class="contact-era__btn-fill" aria-hidden="true"></span>
                    <span class="contact-era__btn-label">
                        <span>Request a call</span>
                        <span aria-hidden="true">Request a call</span>
                    </span>
                </button>
            </form>
        </div>

        <div data-book-call-success hidden>
            <p class="u-eyebrow">Thank you</p>

            <h2 class="mt-3 font-serif text-3xl leading-tight text-balance md:text-4xl">
                We&rsquo;ve received your request
            </h2>

            <p class="mt-3 text-[15px] leading-6 text-ink-muted">
                Thank you. The Borak team will call you back.
            </p>

            <button type="button" class="contact-era__btn mt-6 w-full" data-book-call-close>
                <span class="contact-era__btn-fill" aria-hidden="true"></span>
                <span class="contact-era__btn-label">
                    <span>Done</span>
                    <span aria-hidden="true">Done</span>
                </span>
            </button>
        </div>
    </div>
</div>
