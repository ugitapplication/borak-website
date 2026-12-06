<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\Publishing\PublicationService;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

/**
 * Scheduled records across the six publishable types, grouped by what
 * stands between them and going live:
 *
 * - Ready: the approval gate is satisfied and PublicationService
 *   reports no readiness blockers — the scheduler can publish it.
 * - Needs approval: the current content still needs approval. For
 *   review types that means the record entered review and its current
 *   content does not exactly match an approval; for documents,
 *   committees and governance pages it means no approval is stamped
 *   and the signed-in user does not hold the approve permission (an
 *   approver's own publish stamps the approval, so their items are
 *   never stuck here).
 * - Blocked: the approval gate is satisfied, but PublicationService
 *   reports another readiness blocker (for example a missing short
 *   description). Open the record to see the blocker.
 *
 * Only groups with at least one item are shown. The widget is hidden
 * entirely when nothing the signed-in user may view is scheduled.
 */
class ScheduledItemsWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -5;

    protected ?string $heading = 'Scheduled items';

    protected ?string $description = 'Each item is grouped by what stands between it and going live: still waiting on approval, ready to go, or held back by something else. Open the record to see the details.';

    public static function canView(): bool
    {
        return static::currentUser() !== null && static::groupedCounts() !== [];
    }

    protected function getStats(): array
    {
        $stats = [];

        foreach (static::groupedCounts() as $group) {
            $stats[] = Stat::make($group['label'], $group['count'])
                ->description(static::breakdown($group['parts']))
                ->descriptionIcon($group['icon'])
                ->color($group['color'])
                ->url(static::listUrl($group['resource'], $group['filter'], 'scheduled'));
        }

        return $stats;
    }

    /**
     * Groups with at least one scheduled record the signed-in user may
     * view, in Ready / Needs approval / Blocked order.
     *
     * @return array<int, array{label: string, count: int, parts: array<int, string>, icon: string, color: string, resource: class-string, filter: string}>
     */
    protected static function groupedCounts(): array
    {
        $user = static::currentUser();

        if ($user === null) {
            return [];
        }

        $groups = [
            'ready' => ['label' => 'Ready to publish', 'icon' => 'heroicon-o-check-circle', 'color' => 'success', 'count' => 0, 'parts' => [], 'resource' => null, 'filter' => null],
            'needs_approval' => ['label' => 'Needs approval', 'icon' => 'heroicon-o-clock', 'color' => 'warning', 'count' => 0, 'parts' => [], 'resource' => null, 'filter' => null],
            'blocked' => ['label' => 'Blocked', 'icon' => 'heroicon-o-exclamation-triangle', 'color' => 'danger', 'count' => 0, 'parts' => [], 'resource' => null, 'filter' => null],
        ];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            $perGroup = ['ready' => 0, 'needs_approval' => 0, 'blocked' => 0];

            foreach (static::scheduledRecords($type['model'], $type['status_column']) as $record) {
                $perGroup[static::groupFor($record, $user)]++;
            }

            foreach ($perGroup as $key => $count) {
                if ($count === 0) {
                    continue;
                }

                $groups[$key]['count'] += $count;
                $groups[$key]['parts'][] = $count.' '.str($type['label'])->lower()->toString();

                if ($groups[$key]['resource'] === null) {
                    $groups[$key]['resource'] = $type['resource'];
                    $groups[$key]['filter'] = $type['filter'];
                }
            }
        }

        return array_values(array_filter(
            $groups,
            fn (array $group): bool => $group['count'] > 0,
        ));
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return array<int, Model>
     */
    protected static function scheduledRecords(string $modelClass, string $statusColumn): array
    {
        return static::baseQuery($modelClass)
            ->where($statusColumn, static::scheduledStatusValue($modelClass))
            ->get()
            ->all();
    }

    /**
     * @return 'ready'|'needs_approval'|'blocked'
     */
    protected static function groupFor(Model $record, User $user): string
    {
        if (! static::approvalOk($record, $user)) {
            return 'needs_approval';
        }

        $blockers = app(PublicationService::class)->readiness($record, $user);

        return $blockers === [] ? 'ready' : 'blocked';
    }
}
