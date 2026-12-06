<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Publishing health: published, draft and scheduled counts per content
 * type, plus — where it applies — how many published records have an
 * approval that no longer matches the content (approved, then edited).
 * Only real counts, only for types the signed-in user may view. The
 * widget is hidden entirely when there is nothing to count.
 */
class PublishingHealthWidget extends WorkQueueStatsWidget
{
    protected static ?int $sort = -4;

    protected ?string $heading = 'Publishing health';

    protected ?string $description = 'Published, draft and scheduled counts across the content types you can see. “Approval outdated” means published content that changed after it was approved.';

    public static function canView(): bool
    {
        return static::currentUser() !== null && static::healthRows() !== [];
    }

    protected function getStats(): array
    {
        $stats = [];

        foreach (static::healthRows() as $row) {
            $description = 'Draft '.$row['draft'].' · Scheduled '.$row['scheduled'];

            if ($row['changed'] > 0) {
                $description .= ' · Changed '.$row['changed'];
            }

            if ($row['outdated'] > 0) {
                $description .= ' · Approval outdated: '.$row['outdated'];
            }

            // Cast to string so a zero still renders: Filament treats a
            // numeric 0 value as empty and would leave the stat blank.
            $stats[] = Stat::make($row['label'], (string) $row['published'])
                ->description($description)
                ->descriptionIcon($row['outdated'] > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle')
                ->color($row['outdated'] > 0 ? 'warning' : 'success')
                ->url(static::listUrl($row['resource']));
        }

        return $stats;
    }

    /**
     * Per-type counts, only for types the signed-in user may view and
     * only where the type has at least one record.
     *
     * @return array<int, array{label: string, published: int, draft: int, scheduled: int, changed: int, outdated: int, resource: class-string}>
     */
    protected static function healthRows(): array
    {
        $rows = [];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            $query = static::baseQuery($type['model']);

            // A Changed record is live — its old content is what visitors
            // see — so it counts as published, and is also broken out so
            // pending edits are never invisible in the health counts.
            $published = (clone $query)->whereIn($type['status_column'], [
                static::publishedStatusValue($type['model']),
                static::changedStatusValue($type['model']),
            ])->count();
            $draft = (clone $query)->where($type['status_column'], static::draftStatusValue($type['model']))->count();
            $scheduled = (clone $query)->where($type['status_column'], static::scheduledStatusValue($type['model']))->count();
            $changed = (clone $query)->where($type['status_column'], static::changedStatusValue($type['model']))->count();

            if ($published + $draft + $scheduled === 0) {
                continue;
            }

            // Outdated approval: published content that changed after it
            // was approved. For review types that is the fingerprint
            // check on Published and Changed rows; for maker-checker
            // types a Changed row is exactly that — its approval was
            // voided by the edit — so Changed is the outdated count.
            $outdated = $type['workflow'] === 'review'
                ? static::outdatedApprovalCount($type['model'], $type['status_column'], static::publishedStatusValue($type['model']))
                    + static::outdatedApprovalCount($type['model'], $type['status_column'], static::changedStatusValue($type['model']))
                : $changed;

            $rows[] = [
                'label' => $type['label'].' published',
                'published' => $published,
                'draft' => $draft,
                'scheduled' => $scheduled,
                'changed' => $changed,
                'outdated' => $outdated,
                'resource' => $type['resource'],
            ];
        }

        return $rows;
    }
}
