{{--
    General application — the way in when no named role fits, or when
    the applicant's role is not listed. The form posts with no job
    attached; HR sees it in the inbox as a general application.
--}}
@extends('layouts.site')

@php
    $heroOverlay = true;
@endphp

@section('content')
    <div class="careers-era">
    <section class="careers-era__detail-hero bg-surface-dark text-on-dark" data-header-theme="dark">
        <div class="site-container">
            <x-ui.breadcrumb :items="[
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Careers', 'url' => route('careers.index')],
                ['label' => 'General application'],
            ]" class="careers-era__breadcrumb" />
            <p class="u-eyebrow u-eyebrow--on-dark">General application</p>
            <h1 data-reveal="blur" class="careers-era__detail-title">Tell us what you do.</h1>
            <p class="careers-era__detail-summary">No open role fits you right now, or the role you want is not listed. Send a general application with your CV — we keep it on file and contact you when a role fits.</p>
            @if (filled($contact['email'] ?? null) || filled($contact['phone'] ?? null))
                <p class="careers-era__detail-contact">
                    Prefer to write directly?
                    @if (filled($contact['email'] ?? null))
                        <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                    @endif
                    @if (filled($contact['email'] ?? null) && filled($contact['phone'] ?? null))
                        or call
                    @endif
                    @if (filled($contact['phone'] ?? null))
                        <a href="tel:{{ preg_replace('/[^+\d]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a>
                    @endif
                </p>
            @endif
        </div>
    </section>

    <section class="careers-era__section careers-era__section--apply" aria-labelledby="general-apply-heading" data-header-theme="light">
        <div class="site-container">
            <h2 data-reveal="blur" id="general-apply-heading" class="careers-era__section-title">Send a general application.</h2>
            @include('careers.partials.apply-form', ['job' => null, 'action' => route('careers.apply-general')])
        </div>
    </section>
    </div>
@endsection
