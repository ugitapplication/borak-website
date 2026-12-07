<?php

namespace App\Filament\Widgets;

use App\Enums\PublicationStatus;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

/**
 * Live records with unpublished edits, one stat per content type — the
 * other half of the "awaiting approval" queue (see
 * DraftsAwaitingApprovalWidget).
 *
 * "Unpublished edits" means:
 * - pages, projects and people (review workflow): a Changed record
 *   whose latest review decision is a pending submission, or whose
 *   approval no longer matches the content;
 * - investor documents, committees and governance pages (maker-checker):
 *   a Changed record that has no approval stamped yet.
 *
 * A Changed record is live — the public site still shows the old
 * content — so these are edits waiting to go live, not drafts waiting
 * to be published. The widget is hidden entirely when no live record
 * the signed-in user may view has unpublished edits.
 */
class LiveEditsAwaitingPublicationWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -7;

    protected ?string $heading = 'Live records with unpublished edits';

    protected ?string $description = 'Live pages, projects and people whose latest edits are waiting — a pending review submission, or an approval that no longer matches the content; documents, committees and governance pages that are live with edits and not yet approved.';

    public static function canView(): bool
    {
        return static::currentUser() !== null && static::awaitingCounts() !== [];
    }

    protected function getStats(): array
    {
        $stats = [];

        foreach (static::awaitingCounts() as $row) {
            $stats[] = Stat::make($row['label'], $row['count'])
                ->description($row['description'])
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning')
                ->url(static::listUrl($row['resource'], $row['filter'], 'changed'));
        }

        return $stats;
    }

    /**
     * Per-type live-edits counts, only for types the signed-in user may
     * view and only where the count is above zero.
     *
     * @return array<int, array{label: string, count: int, description: string, resource: class-string, filter: string}>
     */
    protected static function awaitingCounts(): array
    {
        $rows = [];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            $count = $type['workflow'] === 'review'
                ? static::reviewAwaitingCount($type['model'], $type['status_column'])
                : static::flagAwaitingCount($type['model'], $type['status_column']);

            if ($count === 0) {
                continue;
            }

            $rows[] = [
                'label' => $type['label'],
                'count' => $count,
                'description' => $type['workflow'] === 'review'
                    ? 'Edits pending — submitted for review, or approval no longer matches the content'
                    : 'Live with edits, not yet approved',
                'resource' => $type['resource'],
                'filter' => $type['filter'],
            ];
        }

        return $rows;
    }

    /**
     * Live records with unpublished edits for a review-workflow type:
     * a Changed record whose latest review decision is a pending
     * submission, or whose approval no longer matches the content.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected static function reviewAwaitingCount(string $modelClass, string $statusColumn): int
    {
        return static::reviewAwaitingCountForStatus($modelClass, $statusColumn, static::changedStatusValue($modelClass));
    }

    /**
     * Live records with unpublished edits for a maker-checker type: a
     * Changed record that has no approval stamped yet.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected static function flagAwaitingCount(string $modelClass, string $statusColumn): int
    {
        return static::flagAwaitingCountForStatus($modelClass, $statusColumn, PublicationStatus::Changed);
    }
}
