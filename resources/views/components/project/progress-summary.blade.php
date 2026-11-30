@props(['report'])

@php
    $percentage = $report->overallPercentage;
    $lastUpdated = $report->lastUpdatedAt;
@endphp

<div>
    <div class="flex flex-wrap items-baseline justify-between gap-4">
        <span class="text-xs font-semibold tracking-[0.12em] text-muted uppercase">Overall progress</span>
        <span class="font-serif text-4xl leading-none font-normal text-ink">{{ $percentage }}%</span>
    </div>
    <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Overall construction progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
        <div class="progress-fill h-full bg-brand-500" style="width: {{ $percentage }}%"></div>
    </div>
    @if ($lastUpdated)
        <p class="mt-2 text-xs text-muted">Last updated {{ $lastUpdated->format('F j, Y') }}</p>
    @endif
</div>
