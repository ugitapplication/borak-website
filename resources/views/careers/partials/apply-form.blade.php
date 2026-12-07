{{--
    The job application form, used on a job detail page (for that role)
    and on the general-application page (for no role in particular).

    Props: $job (nullable — null is a general application), $action
    (the POST URL). The CV is required, PDF or Word, up to 5 MB, and
    is stored on the private local disk. The consent text carries no
    retention period — none has been confirmed by HR or legal yet.
    There is no mailer, so the success message promises no email.
--}}
@props(['job' => null, 'action'])
@php
    $suffix = $job?->slug ?? 'general';
    $ref = session('application_ref');
@endphp

@if ($ref)
    <div class="careers-era__success" role="status">
        <h3 class="careers-era__success-title">Application received.</h3>
        <p class="careers-era__success-ref">Reference <code>{{ $ref }}</code></p>
        <p>We will contact you.</p>
        <p><a class="link-arrow" href="{{ route('careers.index') }}">See all open roles</a></p>
    </div>
@else
    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="careers-era__form" novalidate>
        @csrf

        <div class="careers-era__form-grid">
            <div class="careers-era__field">
                <label for="name-{{ $suffix }}">Full name</label>
                <input type="text" id="name-{{ $suffix }}" name="name" value="{{ old('name') }}" required minlength="2" maxlength="100" autocomplete="name" @error('name') aria-invalid="true" @enderror>
                @error('name')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="email-{{ $suffix }}">Email</label>
                <input type="email" id="email-{{ $suffix }}" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                @error('email')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="phone-{{ $suffix }}">Phone</label>
                <input type="tel" id="phone-{{ $suffix }}" name="phone" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
                @error('phone')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="experience-{{ $suffix }}">Experience (years) <span class="careers-era__optional">optional</span></label>
                <input type="number" id="experience-{{ $suffix }}" name="experience_years" value="{{ old('experience_years') }}" min="0" max="60" step="0.5" inputmode="decimal" @error('experience_years') aria-invalid="true" @enderror>
                @error('experience_years')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="current-role-{{ $suffix }}">Current role <span class="careers-era__optional">optional</span></label>
                <input type="text" id="current-role-{{ $suffix }}" name="current_role" value="{{ old('current_role') }}" maxlength="100" autocomplete="organization-title" @error('current_role') aria-invalid="true" @enderror>
                @error('current_role')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="current-company-{{ $suffix }}">Current company <span class="careers-era__optional">optional</span></label>
                <input type="text" id="current-company-{{ $suffix }}" name="current_company" value="{{ old('current_company') }}" maxlength="100" autocomplete="organization" @error('current_company') aria-invalid="true" @enderror>
                @error('current_company')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="expected-salary-{{ $suffix }}">Expected salary (BDT) <span class="careers-era__optional">optional</span></label>
                <input type="number" id="expected-salary-{{ $suffix }}" name="expected_salary" value="{{ old('expected_salary') }}" min="0" step="1000" inputmode="numeric" @error('expected_salary') aria-invalid="true" @enderror>
                @error('expected_salary')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="careers-era__field">
                <label for="profile-url-{{ $suffix }}">LinkedIn / portfolio URL <span class="careers-era__optional">optional</span></label>
                <input type="url" id="profile-url-{{ $suffix }}" name="profile_url" value="{{ old('profile_url') }}" maxlength="255" placeholder="https://" @error('profile_url') aria-invalid="true" @enderror>
                @error('profile_url')
                    <p class="careers-era__field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <fieldset class="careers-era__field careers-era__field--full">
            <legend>Notice period <span class="careers-era__optional">optional</span></legend>
            <div class="careers-era__chips">
                @foreach (['Immediate', '1 week', '2 weeks', '1 month', '2 months', '3 months'] as $period)
                    <label class="careers-era__chip">
                        <input type="radio" name="notice_period" value="{{ $period }}" {{ old('notice_period') === $period ? 'checked' : '' }}>
                        <span>{{ $period }}</span>
                    </label>
                @endforeach
            </div>
            @error('notice_period')
                <p class="careers-era__field-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="careers-era__field careers-era__field--full">
            <label for="cover-note-{{ $suffix }}">Cover note <span class="careers-era__optional">optional</span></label>
            <textarea id="cover-note-{{ $suffix }}" name="cover_note" rows="5" maxlength="1500" data-cover-note>{{ old('cover_note') }}</textarea>
            <p class="careers-era__counter"><span data-cover-count>0</span> / 1500</p>
            @error('cover_note')
                <p class="careers-era__field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="careers-era__field careers-era__field--full">
            <span class="careers-era__label" id="cv-label-{{ $suffix }}">Your CV</span>
            <label class="careers-era__dropzone" data-dropzone for="cv-{{ $suffix }}">
                <input type="file" id="cv-{{ $suffix }}" name="cv" accept=".pdf,.doc,.docx" required aria-labelledby="cv-label-{{ $suffix }}" aria-describedby="cv-help-{{ $suffix }}" @error('cv') aria-invalid="true" @enderror>
                <span class="careers-era__dropzone-text">Drag your CV here, or <span class="careers-era__dropzone-browse">browse your files</span></span>
                <span class="careers-era__dropzone-help" id="cv-help-{{ $suffix }}">PDF or Word document, up to 5 MB. Required.</span>
                <span class="careers-era__dropzone-file" data-dropzone-name hidden></span>
            </label>
            @error('cv')
                <p class="careers-era__field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="careers-era__field careers-era__field--full">
            <label class="careers-era__consent">
                <input type="checkbox" name="consent" value="1" required {{ old('consent') ? 'checked' : '' }} @error('consent') aria-invalid="true" @enderror>
                <span>I consent to Borak keeping my application on file and contacting me about this role.</span>
            </label>
            @error('consent')
                <p class="careers-era__field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <button type="submit" class="careers-era__btn careers-era__btn--primary">
                <span class="careers-era__btn-fill" aria-hidden="true"></span>
                <span class="careers-era__btn-label"><span>Submit application</span><span aria-hidden="true">Submit application</span></span>
            </button>
        </div>
    </form>

    <script>
        (function () {
            // Cover-note character counter.
            document.querySelectorAll('[data-cover-note]').forEach(function (note) {
                var counter = note.closest('.careers-era__field').querySelector('[data-cover-count]');
                if (!counter) return;
                var update = function () { counter.textContent = note.value.length; };
                note.addEventListener('input', update);
                update();
            });

            // CV dropzone: drag-and-drop fills the file input and shows
            // the chosen file name. The label itself opens the picker.
            document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
                if (zone.dataset.ready) return;
                zone.dataset.ready = '1';
                var input = zone.querySelector('input[type="file"]');
                var name = zone.querySelector('[data-dropzone-name]');
                if (!input || !name) return;
                var showFile = function () {
                    var file = input.files && input.files[0];
                    if (!file) {
                        name.hidden = true;
                        name.textContent = '';
                        return;
                    }
                    name.hidden = false;
                    name.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                };
                input.addEventListener('change', showFile);
                zone.addEventListener('dragover', function (event) {
                    event.preventDefault();
                    zone.classList.add('is-dragover');
                });
                zone.addEventListener('dragleave', function () {
                    zone.classList.remove('is-dragover');
                });
                zone.addEventListener('drop', function (event) {
                    event.preventDefault();
                    zone.classList.remove('is-dragover');
                    if (event.dataTransfer && event.dataTransfer.files.length > 0) {
                        input.files = event.dataTransfer.files;
                        showFile();
                    }
                });
            });
        })();
    </script>
@endif
