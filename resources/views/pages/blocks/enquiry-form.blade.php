{{--
    Enquiry form section — the homepage's closing chapter and the
    contact page pattern at full width: invitation copy at the left,
    the enquiry form as a cream card at the right, over an optional
    background photograph (deep navy when none is chosen).

    The form posts to the existing enquiry endpoint — submissions land
    in the admin Enquiries inbox first and are emailed second, exactly
    like the contact and project page forms. Direct channels come from
    the same verified site settings the footer uses and render only
    when filled; nothing is invented.
--}}
@php
    use App\Enums\EnquiryPurpose;
    use App\Models\Media;
    use App\Models\Project;

    $background = null;

    if (filled($config['background_media_id'] ?? null)) {
        $background = Media::query()
            ->whereKey((int) $config['background_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $contact = app(\App\Support\Settings\SettingsService::class)->contact();
    $phone = $contact['phone'] ?? null;
    $email = $contact['email'] ?? null;
    $address = $contact['address'] ?? null;
    $hasContactDetails = filled($phone) || filled($email) || filled($address);

    $projects = Project::query()
        ->published()
        ->orderBy('display_order')
        ->orderBy('name')
        ->get(['id', 'name']);

    $fieldId = 'enquiry-'.$block->uuid;
    $inputClass = 'mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
@endphp

<section class="relative overflow-hidden bg-era-navy-deep text-on-dark" data-block-uuid="{{ $block->uuid }}">
    @if ($background !== null)
        <x-ui.image
            :media="$background"
            alt=""
            loading="lazy"
            sizes="100vw"
            class="absolute inset-0 h-full w-full object-cover"
        />
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-era-navy-deep/90 via-era-navy-deep/70 to-era-navy-deep/40"></div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-era-navy-deep/80 via-transparent to-era-navy-deep/30"></div>
    @endif

    <div class="site-container relative py-16 md:py-24">
        <div class="grid items-start gap-12 lg:grid-cols-12 lg:gap-14">
            <div class="lg:col-span-5" data-reveal>
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance">
                    {{ $config['heading'] }}
                </h2>

                @if (filled($config['description'] ?? null))
                    <p class="mt-4 max-w-md text-lg leading-8 text-on-dark-muted">
                        {{ $config['description'] }}
                    </p>
                @endif

                @if ($hasContactDetails)
                    <dl class="mt-10 space-y-5 border-t border-white/15 pt-8">
                        @if (filled($phone))
                            <div>
                                <dt class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Phone</dt>
                                <dd class="mt-1 text-lg"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $phone }}</a></dd>
                            </div>
                        @endif
                        @if (filled($email))
                            <div>
                                <dt class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Email</dt>
                                <dd class="mt-1 text-lg"><a href="mailto:{{ $email }}" class="underline decoration-white/30 underline-offset-4 transition-colors hover:decoration-white">{{ $email }}</a></dd>
                            </div>
                        @endif
                        @if (filled($address))
                            <div>
                                <dt class="text-[11px] font-semibold tracking-[0.22em] text-on-dark-muted uppercase">Head office</dt>
                                <dd class="mt-1 leading-7 text-on-dark/85"><address class="not-italic">{{ $address }}</address></dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </div>

            <div class="lg:col-span-7" data-reveal>
                <div class="bg-era-cream p-6 text-ink md:p-9 lg:ml-auto lg:max-w-2xl">
                    @if (session('enquiry_sent'))
                        <div class="border border-line bg-surface-subtle px-6 py-8 text-center" role="status">
                            <p class="font-serif text-2xl">Thank you.</p>
                            <p class="mx-auto mt-2 max-w-md leading-7 text-muted">Your enquiry has been received — the sales team will contact you shortly.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('enquiries.store') }}" class="grid gap-5">
                            @csrf

                            <input type="hidden" name="source_page" value="{{ request()->path() }}">

                            <div>
                                <label for="{{ $fieldId }}-name" class="block text-sm font-medium text-ink">Your name</label>
                                <input id="{{ $fieldId }}-name" name="name" type="text" required maxlength="100" autocomplete="name" value="{{ old('name') }}" class="{{ $inputClass }}">
                                @error('name')
                                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="{{ $fieldId }}-phone" class="block text-sm font-medium text-ink">Phone</label>
                                    <input id="{{ $fieldId }}-phone" name="phone" type="tel" required maxlength="30" autocomplete="tel" value="{{ old('phone') }}" class="{{ $inputClass }}">
                                    @error('phone')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="{{ $fieldId }}-email" class="block text-sm font-medium text-ink">Email (optional)</label>
                                    <input id="{{ $fieldId }}-email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}" class="{{ $inputClass }}">
                                    @error('email')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid gap-5 {{ $projects->isNotEmpty() ? 'sm:grid-cols-2' : '' }}">
                                <div>
                                    <label for="{{ $fieldId }}-purpose" class="block text-sm font-medium text-ink">What would you like to do?</label>
                                    <select id="{{ $fieldId }}-purpose" name="purpose" required class="{{ $inputClass }}">
                                        @foreach (EnquiryPurpose::options() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('purpose', 'enquire') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('purpose')
                                        <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if ($projects->isNotEmpty())
                                    <div>
                                        <label for="{{ $fieldId }}-project" class="block text-sm font-medium text-ink">Project of interest (optional)</label>
                                        <select id="{{ $fieldId }}-project" name="project_id" class="{{ $inputClass }}">
                                            <option value="">General enquiry</option>
                                            @foreach ($projects as $project)
                                                <option value="{{ $project->id }}" @selected((string) old('project_id') === (string) $project->id)>{{ $project->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('project_id')
                                            <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label for="{{ $fieldId }}-message" class="block text-sm font-medium text-ink">Your message</label>
                                <textarea id="{{ $fieldId }}-message" name="message" required rows="4" maxlength="2000" class="{{ $inputClass }}">{{ old('message') }}</textarea>
                                @error('message')
                                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <input id="{{ $fieldId }}-consent" name="consent" type="checkbox" value="1" required class="h-4 w-4 accent-[#0F298F]">
                                <label for="{{ $fieldId }}-consent" class="ml-2 text-sm text-ink">I agree to be contacted about this enquiry.</label>
                                @error('consent')
                                    <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Honeypot: hidden from real visitors, filled in by spam bots. --}}
                            <div aria-hidden="true" class="hidden">
                                <label for="{{ $fieldId }}-website">Leave this field empty</label>
                                <input id="{{ $fieldId }}-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
                            </div>

                            <button type="submit" class="contact-era__btn w-full">
                                <span class="contact-era__btn-fill" aria-hidden="true"></span>
                                <span class="contact-era__btn-label">
                                    <span>{{ $config['submit_label'] ?? 'Send enquiry' }}</span>
                                    <span aria-hidden="true">{{ $config['submit_label'] ?? 'Send enquiry' }}</span>
                                </span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
