{{--
    Public enquiry form (Phase 2).
    Used on a project page ($enquiryProject is the Project, or null) and on
    the contact page ($enquiryProject is null). Submissions are stored in
    the admin Enquiries inbox first and emailed to sales second — a mail
    failure never loses the enquiry. No prices are shown or asked for:
    decision Q7 is unanswered, so the visitor is told to enquire for
    pricing instead.

    With $bare, only the success message and the form itself render —
    the contact page's hub card supplies its own heading and frame.
--}}
@php
    use App\Enums\EnquiryPurpose;
@endphp
@unless ($bare ?? false)
    <section id="enquire" aria-labelledby="enquiry-form-heading" class="mt-12 border-t border-line pt-12">
        <h2 id="enquiry-form-heading" class="text-lg font-semibold">
            @if ($enquiryProject)
                Enquire about {{ $enquiryProject->name }}
            @else
                Send an enquiry
            @endif
        </h2>

        <p class="mt-2 max-w-2xl text-sm text-muted">
            Tell us how to reach you and the sales team will get back to you.
            @if ($enquiryProject)
                To find out the price, please enquire — pricing is confirmed by the sales team.
            @endif
        </p>
@endunless

    @if (session('enquiry_sent'))
        <p class="mt-6 border border-accent bg-surface-subtle px-5 py-4 text-sm font-medium text-ink" role="status">
            Thank you — your enquiry has been received. The sales team will contact you shortly.
        </p>
    @else
        <form method="POST" action="{{ route('enquiries.store') }}" class="mt-6 grid max-w-2xl gap-5">
            @csrf

            @if ($enquiryProject)
                <input type="hidden" name="project_id" value="{{ $enquiryProject->getKey() }}">
            @endif

            <input type="hidden" name="source_page" value="{{ $sourcePage ?? request()->path() }}">

            <div>
                <label for="enquiry-name" class="block text-sm font-medium text-ink">Your name</label>
                <input
                    id="enquiry-name"
                    name="name"
                    type="text"
                    required
                    maxlength="100"
                    autocomplete="name"
                    value="{{ old('name') }}"
                    class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                @error('name')
                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="enquiry-phone" class="block text-sm font-medium text-ink">Phone</label>
                    <input
                        id="enquiry-phone"
                        name="phone"
                        type="tel"
                        required
                        maxlength="30"
                        autocomplete="tel"
                        value="{{ old('phone') }}"
                        class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                    @error('phone')
                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="enquiry-email" class="block text-sm font-medium text-ink">Email (optional)</label>
                    <input
                        id="enquiry-email"
                        name="email"
                        type="email"
                        maxlength="255"
                        autocomplete="email"
                        value="{{ old('email') }}"
                        class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                    @error('email')
                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="enquiry-purpose" class="block text-sm font-medium text-ink">What would you like to do?</label>
                <select
                    id="enquiry-purpose"
                    name="purpose"
                    required
                    class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    @foreach (EnquiryPurpose::options() as $value => $label)
                        <option value="{{ $value }}" @selected(old('purpose', $selectedPurpose ?? 'enquire') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('purpose')
                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="enquiry-message" class="block text-sm font-medium text-ink">Your message</label>
                <textarea
                    id="enquiry-message"
                    name="message"
                    required
                    rows="4"
                    maxlength="2000"
                    class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >{{ old('message') }}</textarea>
                @error('message')
                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <input
                    id="enquiry-consent"
                    name="consent"
                    type="checkbox"
                    value="1"
                    required
                    class="h-4 w-4 accent-[#0F298F]"
                >
                <label for="enquiry-consent" class="ml-2 text-sm text-ink">I agree to be contacted about this enquiry.</label>
                @error('consent')
                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Honeypot: hidden from real visitors, filled in by spam bots. --}}
            <div aria-hidden="true" class="hidden">
                <label for="enquiry-website">Leave this field empty</label>
                <input id="enquiry-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
            </div>

            <div>
                @if ($pillSubmit ?? false)
                    {{-- D6 pill submit, contact page only: the same pill
                         the contact hero buttons use, with the rising
                         brand fill and rolling label. Every other page
                         that includes this partial keeps the rectangular
                         button below. --}}
                    <button type="submit" class="contact-era__btn">
                        <span class="contact-era__btn-fill" aria-hidden="true"></span>
                        <span class="contact-era__btn-label">
                            <span>Send enquiry</span>
                            <span aria-hidden="true">Send enquiry</span>
                        </span>
                    </button>
                @else
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 border border-accent bg-accent px-6 py-3 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        Send enquiry
                    </button>
                @endif
            </div>
        </form>
    @endif
@unless ($bare ?? false)
    </section>
@endunless
