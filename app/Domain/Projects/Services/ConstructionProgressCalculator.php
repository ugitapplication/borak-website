<?php

namespace App\Domain\Projects\Services;

use App\Enums\ProgressCalculationMode;
use App\Models\Project;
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

        $workItems = $project->workItems()->active()->get();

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
