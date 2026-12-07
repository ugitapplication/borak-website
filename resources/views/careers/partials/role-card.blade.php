{{--
    One open role, as shown in the Open Roles list and the "More roles"
    row on a job detail page.

    The salary cell renders only when HR entered a figure for the job;
    when no figure was entered the cell is omitted entirely — the page
    never prints "Negotiable".
--}}
@props(['job'])
@php
    $salary = $job->salaryDisplay();
@endphp
<article class="careers-era__role" data-job-id="{{ $job->id }}">
    <div class="careers-era__role-main">
        <h3 class="careers-era__role-title">
            <a href="{{ route('careers.show', $job) }}">{{ $job->title }}</a>
        </h3>
        <p class="careers-era__role-meta">{{ $job->department }} · {{ $job->location }} · {{ $job->type->label() }}</p>
        @if (filled($job->summary))
            <p class="careers-era__role-summary">{{ strip_tags($job->summary) }}</p>
        @endif
    </div>
    <div class="careers-era__role-side">
        @if ($salary !== null)
            <p class="careers-era__role-salary">{{ $salary }}</p>
        @endif
        <p class="careers-era__role-deadline">
            {{ $job->deadlineLabel() }}
            @if ($job->isClosingSoon())
                <span class="careers-era__badge careers-era__badge--warning">Closing soon</span>
            @endif
        </p>
        <p class="careers-era__role-openings">{{ $job->openingsLabel() }}</p>
        <a class="careers-era__role-link link-arrow" href="{{ route('careers.show', $job) }}">View role</a>
    </div>
</article>
