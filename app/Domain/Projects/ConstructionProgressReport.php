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
 * Work items are mapped to a minimal display shape. Remarks are included
 * when present: they are the project's public progress note, shown on the
 * construction progress page under the work item. Internal audit fields
 * never reach a public view.
 */
final class ConstructionProgressReport
{
    /**
     * Ordered, active work items projected for display. Remarks are the
     * public progress note for the item, or null when none was written.
     *
     * @param  Collection<int, array{name: string, percentage: int, status: string, remarks: string|null}>  $workItems
     */
    public function __construct(
        public readonly int $overallPercentage,
        public readonly ProgressCalculationMode $mode,
        public readonly Collection $workItems,
        public readonly ?CarbonInterface $lastUpdatedAt,
    ) {}
}
