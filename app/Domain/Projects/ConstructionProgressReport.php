<?php

namespace App\Domain\Projects;

use App\Enums\ProgressCalculationMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Read-only public projection of a project's construction progress,
 * produced exclusively by ConstructionProgressCalculator::resolve(),
 * the single authoritative availability rule for the public feature.
 * A null report means no valid, publicly displayable progress exists —
 * the detail summary is hidden and the progress route returns 404.
 * Remarks are the project's public progress note; internal audit fields
 * never reach a public view.
 */
final class ConstructionProgressReport
{
    /**
     * @param  Collection<int, array{name: string, percentage: int, status: string, remarks: string|null}>  $workItems
     */
    public function __construct(
        public readonly int $overallPercentage,
        public readonly ProgressCalculationMode $mode,
        public readonly Collection $workItems,
        public readonly ?CarbonInterface $lastUpdatedAt,
    ) {}
}
