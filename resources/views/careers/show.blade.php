{{--
    Job detail — a fixed page built in code (D3). Hero (title, summary,
    meta strip) → numbered lists → "What you will get" + benefits link
    → sticky sidebar (live countdown to deadline, salary/openings,
    "Apply now", "Copy link") → Apply section → up to 3 more roles
    (same-department first). The salary cell renders only when HR
    entered a figure; the countdown renders only when the role has a
    deadline.
--}}
@extends('layouts.site')

@php
    $heroOverlay = true;
    $salary = $job->salaryDisplay();
@endphp

@section('content')
    <div class="careers-era">
    <section class="careers-era__detail-hero bg-surface-dark text-on-dark" data-header-theme="dark">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Careers', 'url' => route('careers.index')],
                ['label' => $job->title],
            ]" class="careers-era__breadcrumb" />
            <p class="u-eyebrow u-eyebrow--on-dark">{{ $job->department }} · {{ $job->location }}</p>
            <h1 data-reveal="blur" class="careers-era__detail-title">{{ $job->title }}</h1>
            @if (filled($job->summary))
                <p class="careers-era__detail-summary">{{ $job->summary }}</p>
            @endif
            <dl class="careers-era__meta-strip">
                <div class="careers-era__meta-item">
                    <dt>Location</dt>
                    <dd>{{ $job->location }}</dd>
                </div>
                <div class="careers-era__meta-item">
                    <dt>Type</dt>
                    <dd>{{ $job->type->label() }}</dd>
                </div>
                @if (filled($job->experience))
                    <div class="careers-era__meta-item">
                        <dt>Experience</dt>
                        <dd>{{ $job->experience }}</dd>
                    </div>
                @endif
                @if ($salary !== null)
                    <div class="careers-era__meta-item">
                        <dt>Salary</dt>
                        <dd>{{ $salary }}</dd>
                    </div>
                @endif
                <div class="careers-era__meta-item">
                    <dt>Openings</dt>
                    <dd>{{ $job->openingsLabel() }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="careers-era__section" data-header-theme="light">
        <div class="site-container careers-era__detail-grid">
            <div class="careers-era__detail-main">
                <h2 class="careers-era__detail-heading">What you will do</h2>
                <ol class="careers-era__numbered-list">
                    @foreach ($job->lines('responsibilities') as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>

                <h2 class="careers-era__detail-heading">What you will bring</h2>
                <ol class="careers-era__numbered-list">
                    @foreach ($job->lines('requirements') as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>

                @if ($job->lines('nice_to_have') !== [])
                    <h2 class="careers-era__detail-heading">Nice to have</h2>
                    <ol class="careers-era__numbered-list">
                        @foreach ($job->lines('nice_to_have') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ol>
                @endif

                @if ($benefits->isNotEmpty())
                    <h2 class="careers-era__detail-heading">What you will get</h2>
                    <dl class="careers-era__payslip">
                        @foreach ($benefits as $benefit)
                            <div class="careers-era__payslip-row">
                                <dt>{{ $benefit->title }}</dt>
                                <dd>{{ $benefit->body }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p><a class="link-arrow" href="{{ route('careers.index') }}#benefits">See all benefits on the Careers page</a></p>
                @endif
            </div>

            <aside class="careers-era__sidebar" aria-label="Apply for this role">
                <div class="careers-era__sidebar-card">
                    @if ($job->deadline !== null)
                        <p class="careers-era__sidebar-label">Applications close in</p>
                        <p class="careers-era__countdown" data-countdown="{{ $job->deadline->copy()->endOfDay()->toIso8601String() }}">{{ $job->deadlineLabel() }}</p>
                    @else
                        <p class="careers-era__sidebar-label">Applications</p>
                        <p class="careers-era__countdown">Rolling — apply any time</p>
                    @endif
                    @if ($salary !== null)
                        <p class="careers-era__sidebar-label">Salary</p>
                        <p class="careers-era__sidebar-value">{{ $salary }}</p>
                    @endif
                    <p class="careers-era__sidebar-label">Openings</p>
                    <p class="careers-era__sidebar-value">{{ $job->openingsLabel() }}</p>
                    <a href="#apply" class="careers-era__btn careers-era__btn--primary careers-era__btn--block">
                        <span class="careers-era__btn-fill" aria-hidden="true"></span>
                        <span class="careers-era__btn-label"><span>Apply now</span><span aria-hidden="true">Apply now</span></span>
                    </a>
                    <button type="button" class="careers-era__copy-link" data-copy-link>Copy link</button>
                </div>
            </aside>
        </div>
    </section>

    <section class="careers-era__section careers-era__section--apply" id="apply" aria-labelledby="apply-heading" data-header-theme="light">
        <div class="site-container">
            <p class="u-eyebrow">Apply</p>
            <h2 data-reveal="blur" id="apply-heading" class="careers-era__section-title">Apply for {{ $job->title }}.</h2>
            @include('careers.partials.apply-form', ['job' => $job, 'action' => route('careers.apply', $job)])
        </div>
    </section>

    @if ($moreRoles->isNotEmpty())
        <section class="careers-era__section" aria-labelledby="more-roles-heading" data-header-theme="light">
            <div class="site-container">
                <p class="u-eyebrow">More roles</p>
                <h2 data-reveal="blur" id="more-roles-heading" class="careers-era__section-title">Other open roles.</h2>
                <div class="careers-era__roles">
                    @foreach ($moreRoles as $role)
                        @include('careers.partials.role-card', ['job' => $role])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    </div>

    <script>
        (function () {
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Live countdown to the deadline (end of the deadline day).
            // Static under reduced motion: the deadline date, no ticking.
            var countdown = document.querySelector('[data-countdown]');
            if (countdown) {
                var target = new Date(countdown.dataset.countdown).getTime();
                var render = function () {
                    var diff = target - Date.now();
                    if (diff <= 0) {
                        countdown.textContent = 'Applications closed';
                        return false;
                    }
                    var days = Math.floor(diff / 86400000);
                    var hours = Math.floor(diff % 86400000 / 3600000);
                    var minutes = Math.floor(diff % 3600000 / 60000);
                    var seconds = Math.floor(diff % 60000 / 1000);
                    countdown.textContent = days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's';
                    return true;
                };
                if (reduceMotion) {
                    var date = new Date(target);
                    countdown.textContent = 'Closes ' + date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                } else if (render()) {
                    window.setInterval(render, 1000);
                }
            }

            // Copy the page link to the clipboard.
            var copyButton = document.querySelector('[data-copy-link]');
            if (copyButton) {
                copyButton.addEventListener('click', function () {
                    var url = window.location.href;
                    var done = function () {
                        copyButton.textContent = 'Copied';
                        window.setTimeout(function () { copyButton.textContent = 'Copy link'; }, 2000);
                    };
                    var fallback = function () {
                        var input = document.createElement('input');
                        input.value = url;
                        document.body.appendChild(input);
                        input.select();
                        try { document.execCommand('copy'); done(); } catch (e) { /* leave the button as-is */ }
                        document.body.removeChild(input);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(url).then(done, fallback);
                    } else {
                        fallback();
                    }
                });
            }
        })();
    </script>
@endsection
