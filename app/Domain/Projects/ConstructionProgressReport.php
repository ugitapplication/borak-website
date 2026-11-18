<?php

namespace App\Domain\Projects;

use App\Enums\ProgressCalculationMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Read-only public projection of a project's construction progress.
 *
 * Produced exclusively by ConstructionProgressCalculator::resolve(), which is
 * the single authoritative availability rule for the public feature. A null
 * report means no valid, publicly displayable progress exists — the project
 * detail summary is hidden and the construction-progress route returns 404.
 *
 * Work items are mapped to a minimal display shape so private remarks and
 * internal audit fields can never reach a public view.
 */
final class ConstructionProgressReport
{
    /**
     * Ordered, active work items projected for display (remarks omitted).
     *
     * @param  Collection<int, array{name: string, percentage: int, status: string}>  $workItems
     */
    public function __construct(
        public readonly int $overallPercentage,
        public readonly ProgressCalculationMode $mode,
        public readonly Collection $workItems,
        public readonly ?CarbonInterface $lastUpdatedAt,
    ) {}
}
