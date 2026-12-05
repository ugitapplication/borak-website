<?php

namespace App\Filament\Widgets;

use App\Enums\PublicationStatus;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

/**
 * Drafts waiting on an approver, one stat per content type.
 *
 * "Awaiting approval" means:
 * - pages, projects and people (review workflow): a draft whose latest
 *   review decision is a pending submission, or a draft or Changed
 *   record whose approval no longer matches the content (approved, then
 *   edited — a Changed record is live with edits waiting, so it waits
 *   on an approver exactly like a draft does);
 * - investor documents, committees and governance pages (maker-checker):
 *   a draft or Changed record that has no approval stamped yet.
 *
 * A draft that was never submitted for review is not counted here — it
 * is not waiting on anyone yet. The widget is hidden entirely when no
 * draft the signed-in user may view is awaiting approval.
 */
class DraftsAwaitingApprovalWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -7;

    protected ?string $heading = 'Drafts awaiting approval';

    protected ?string $description = 'Pages, projects and people with a pending review submission or an approval that no longer matches the content; documents, committees and governance pages that are drafts and not yet approved.';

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
                ->color('info')
                ->url(static::listUrl($row['resource'], $row['filter'], 'draft'));
        }

        return $stats;
    }

    /**
     * Per-type awaiting-approval counts, only for types the signed-in
     * user may view and only where the count is above zero.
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
                    ? 'Submitted for review, or approval no longer matches the content'
                    : 'Draft, not yet approved',
                'resource' => $type['resource'],
                'filter' => $type['filter'],
            ];
        }

        return $rows;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected static function reviewAwaitingCount(string $modelClass, string $statusColumn): int
    {
        $draftStatus = static::draftStatusValue($modelClass);

        $pendingIds = static::pendingSubmissionIds($modelClass);

        $pending = $pendingIds === []
            ? 0
            : static::baseQuery($modelClass)
                ->where($statusColumn, $draftStatus)
                ->whereIn('id', $pendingIds)
                ->count();

        return $pending
            + static::outdatedApprovalCount($modelClass, $statusColumn, $draftStatus)
            + static::outdatedApprovalCount($modelClass, $statusColumn, static::changedStatusValue($modelClass));
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected static function flagAwaitingCount(string $modelClass, string $statusColumn): int
    {
        return static::baseQuery($modelClass)
            ->whereIn($statusColumn, [PublicationStatus::Draft, PublicationStatus::Changed])
            ->where(function ($query): void {
                $query->whereNull('approved_by')->orWhereNull('approved_at');
            })
            ->count();
    }
}
