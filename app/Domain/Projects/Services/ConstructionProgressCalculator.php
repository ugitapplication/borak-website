<?php

namespace App\Domain\Projects\Services;

use App\Domain\Projects\ConstructionProgressReport;
use App\Enums\ProgressCalculationMode;
use App\Models\Project;
use App\Models\ProjectProgressHistory;
use App\Models\ProjectWorkItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Construction progress calculation service.
 *
 * Supports two modes:
 *   - Manual: saved manual_progress_percentage is authoritative.
 *   - Automatic: weighted average of active work items.
 *
 * Weights are handled as integer hundredths to avoid floating-point error.
 */
final class ConstructionProgressCalculator
{
    /**
     * Calculate the overall construction progress percentage for a project.
     *
     * @return int|null Returns null if calculation is not possible (e.g., no active work items)
     *
     * @throws ValidationException when automatic mode configuration is invalid
     */
    public function overall(Project $project): ?int
    {
        if ($project->progress_calculation_mode === ProgressCalculationMode::Manual) {
            return $project->manual_progress_percentage;
        }

        return $this->weightedOverall($project->workItems()->active()->get());
    }

    /**
     * The single authoritative availability/resolution rule for the public
     * construction progress feature.
     *
     * Returns a report only when the project has valid, publicly displayable
     * progress. Never throws and never fabricates a value: Manual mode requires
     * a set percentage, Automatic mode requires active work items whose weights
     * sum to exactly 100%. Anything else — an unset percentage, an invalid or
     * empty weighted set — returns null, so callers can hide the detail summary
     * and return 404 for the direct route without duplicating the conditions.
     */
    public function resolve(Project $project): ?ConstructionProgressReport
    {
        $mode = $project->progress_calculation_mode ?? ProgressCalculationMode::Manual;

        if ($mode === ProgressCalculationMode::Manual) {
            $percentage = $project->manual_progress_percentage;

            if ($percentage === null || $percentage < 0 || $percentage > 100) {
                return null;
            }

            return $this->report(
                $project,
                (int) $percentage,
                $project->workItems()->active()->get(),
            );
        }

        $workItems = $project->workItems()->active()->get();

        try {
            $percentage = $this->weightedOverall($workItems);
        } catch (ValidationException) {
            return null;
        }

        return $this->report($project, $percentage, $workItems);
    }

    /**
     * Weighted-average percentage for a set of active work items.
     *
     * @param  Collection<int, ProjectWorkItem>  $workItems
     *
     * @throws ValidationException when the weighted set is invalid
     */
    private function weightedOverall(Collection $workItems): int
    {
        if ($workItems->isEmpty()) {
            throw ValidationException::withMessages([
                'data.work_items' => 'At least one work item is required for automatic progress calculation.',
            ]);
        }

        $weightSum = 0;
        $weightedProgressSum = 0;

        foreach ($workItems as $workItem) {
            $weight = $this->weightToHundredths($workItem->weight_percentage);

            if ($weight <= 0) {
                throw ValidationException::withMessages([
                    'data.work_items.'.$workItem->getKey() => 'Weight percentage must be positive.',
                ]);
            }

            $weightedProgressSum += $workItem->progress_percentage * $weight;
            $weightSum += $weight;
        }

        if ($weightSum === 0) {
            throw ValidationException::withMessages([
                'data.work_items' => 'At least one work item must have a valid weight.',
            ]);
        }

        if ($weightSum !== 10000) {
            throw ValidationException::withMessages([
                'data.work_items' => 'Total weight of active work items must equal exactly 100%.',
            ]);
        }

        // percentage = sum(progress * weight_hundredths) / 10000
        // Round half up to nearest integer.
        $percentage = (float) $weightedProgressSum / 10000.0;

        return $this->roundHalfUp($percentage);
    }

    /**
     * Build the public report for a valid configuration.
     *
     * @param  Collection<int, ProjectWorkItem>  $workItems
     */
    private function report(Project $project, int $percentage, Collection $workItems): ConstructionProgressReport
    {
        return new ConstructionProgressReport(
            overallPercentage: $percentage,
            mode: $project->progress_calculation_mode ?? ProgressCalculationMode::Manual,
            workItems: $workItems->map(static fn (ProjectWorkItem $item): array => [
                'name' => $item->name,
                'percentage' => $item->progress_percentage,
                'status' => $item->status(),
                'remarks' => filled($item->remarks) ? trim((string) $item->remarks) : null,
            ])->values(),
            lastUpdatedAt: $this->lastUpdatedAt($project),
        );
    }

    /**
     * Latest progress change time, falling back to the project's own update
     * time when no history exists. Null is only possible when the project row
     * itself has no timestamp.
     */
    private function lastUpdatedAt(Project $project): ?CarbonInterface
    {
        $latest = ProjectProgressHistory::query()
            ->where('project_id', $project->getKey())
            ->latest('created_at')
            ->latest('id')
            ->value('created_at');

        return $latest ?? $project->updated_at;
    }

    /**
     * Get total configured weight for active work items (hundredths, 0-10000).
     */
    public function weightTotal(Project $project): int
    {
        $workItems = $project->workItems()->active()->get();

        $sum = 0;
        foreach ($workItems as $item) {
            $sum += $this->weightToHundredths($item->weight_percentage);
        }

        return $sum;
    }

    /**
     * Convert a decimal percentage string to integer hundredths.
     *
     * Handles values such as "25.50" -> 2550 without floating-point error.
     */
    private function weightToHundredths(mixed $weight): int
    {
        $weightStr = trim((string) ($weight ?? ''));

        if ($weightStr === '') {
            return 0;
        }

        $parts = explode('.', $weightStr, 2);
        $integerPart = (int) ($parts[0] ?? '0');
        $fractionPart = $parts[1] ?? '';

        // Pad/truncate fraction to exactly 2 digits.
        $fractionPart = str_pad($fractionPart, 2, '0');
        $fractionPart = substr($fractionPart, 0, 2);

        return $integerPart * 100 + (int) $fractionPart;
    }

    /**
     * Round a percentage to nearest integer using round half up.
     */
    private function roundHalfUp(float $value): int
    {
        return (int) floor($value + 0.5);
    }
}
