@props(['report', 'project' => null])

@php
    $percentage = $report->overallPercentage;
    $lastUpdated = $report->lastUpdatedAt;
    $completedAt = $project !== null
        && $project->project_status === \App\Enums\ProjectStatus::Completed
        && $project->actual_completion_at !== null
            ? $project->actual_completion_at
            : null;
@endphp

<div class="project-detail__progress-summary">
    <div class="project-detail__progress-pct">{{ $percentage }}<small>%</small></div>
    @if ($completedAt)
        <p class="project-detail__progress-completed">Completed {{ $completedAt->format('F Y') }}</p>
    @else
        <div class="project-detail__progress-bar" role="progressbar" aria-label="Overall construction progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
            <div class="progress-fill" style="width: {{ $percentage }}%"></div>
        </div>
        @if ($lastUpdated)
            <p class="project-detail__progress-updated">Last updated {{ $lastUpdated->format('F j, Y') }}</p>
        @endif
    @endif
</div>
