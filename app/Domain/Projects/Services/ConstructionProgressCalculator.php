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
 * Manual: the saved percentage is authoritative. Automatic: weighted
 * average of active work items. Weights are integer hundredths to
 * avoid floating-point error.
 */
final class ConstructionProgressCalculator
{
    /**
     * @return int|null Null when calculation is not possible (e.g. no active work items)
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
     * The single availability rule for the public progress feature. Never
     * throws and never fabricates a value: Manual needs a set percentage,
     * Automatic needs active work items whose weights sum to exactly 100%.
     * Anything else returns null, so callers hide the summary and return
     * 404 for the direct route without duplicating the conditions.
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

        $percentage = (float) $weightedProgressSum / 10000.0;

        return $this->roundHalfUp($percentage);
    }

    /**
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

    private function lastUpdatedAt(Project $project): ?CarbonInterface
    {
        $latest = ProjectProgressHistory::query()
            ->where('project_id', $project->getKey())
            ->latest('created_at')
            ->latest('id')
            ->value('created_at');

        return $latest ?? $project->updated_at;
    }

    public function weightTotal(Project $project): int
    {
        $workItems = $project->workItems()->active()->get();

        $sum = 0;
        foreach ($workItems as $item) {
            $sum += $this->weightToHundredths($item->weight_percentage);
        }

        return $sum;
    }

    private function weightToHundredths(mixed $weight): int
    {
        $weightStr = trim((string) ($weight ?? ''));

        if ($weightStr === '') {
            return 0;
        }

        $parts = explode('.', $weightStr, 2);
        $integerPart = (int) ($parts[0] ?? '0');
        $fractionPart = $parts[1] ?? '';

        $fractionPart = str_pad($fractionPart, 2, '0');
        $fractionPart = substr($fractionPart, 0, 2);

        return $integerPart * 100 + (int) $fractionPart;
    }

    private function roundHalfUp(float $value): int
    {
        return (int) floor($value + 0.5);
    }
}
