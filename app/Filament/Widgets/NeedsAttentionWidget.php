<?php

namespace App\Filament\Widgets;

use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Widgets\Concerns\HasWorkQueue;
use App\Models\ContentReview;
use App\Models\User;
use App\Support\Reviews\ReviewStatusResolver;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Needs attention — the dashboard's main body. One merged queue, one
 * row per waiting item, replacing the four overlapping queue widgets
 * (drafts awaiting approval, live edits, scheduled items, publishing
 * health).
 *
 * Groups, in order:
 * 1. Waiting for approval — Draft or Changed records submitted for
 *    review and not yet decided, or whose approval no longer matches
 *    the content; documents, committees and governance pages that are
 *    drafts or live with edits and not yet approved.
 * 2. Ready to publish — Draft or Changed records whose current content
 *    matches an approval, waiting for the Publish button.
 * 3. Scheduled — records with a future publish date, grouped by date,
 *    each tagged with what stands between it and going live.
 *
 * Permission behaviour (permission-based, never role-based):
 * - "Waiting for approval" rows are visible to users who hold the
 *   approve permission for that type, and to the submitter — a user
 *   without the approve permission sees only their own submissions,
 *   badged "Submitted by you".
 * - "Ready to publish" rows are visible only to users who hold the
 *   direct-publish permission for that type.
 * - Every row is additionally gated by the record's view policy.
 */
class NeedsAttentionWidget extends Widget
{
    use HasWorkQueue;

    protected string $view = 'filament.widgets.needs-attention';

    /**
     * A work queue must be visible on first paint, not arrive after a
     * lazy load: until the rows arrive the dashboard looks empty.
     */
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -10;

    public static function canView(): bool
    {
        $user = static::currentUser();

        if ($user === null) {
            return false;
        }

        foreach (static::publishableTypes() as $type) {
            if (static::canViewType($type['model'])) {
                return true;
            }
        }

        return false;
    }

    protected function getViewData(): array
    {
        $user = static::currentUser();

        if ($user === null) {
            return ['groups' => [], 'total' => 0, 'pagesUrl' => PageResource::getUrl('index')];
        }

        $groups = [
            [
                'key' => 'waiting',
                'label' => 'Waiting for approval',
                'rows' => $this->waitingRows($user),
                'dateGroups' => null,
            ],
            [
                'key' => 'ready',
                'label' => 'Ready to publish',
                'rows' => $this->readyRows($user),
                'dateGroups' => null,
            ],
            [
                'key' => 'scheduled',
                'label' => 'Scheduled',
                'rows' => [],
                'dateGroups' => $this->scheduledDateGroups($user),
            ],
        ];

        $total = 0;

        foreach ($groups as $group) {
            $total += $group['key'] === 'scheduled'
                ? collect($group['dateGroups'])->sum(fn (array $dateGroup): int => count($dateGroup['rows']))
                : count($group['rows']);
        }

        return [
            'groups' => $groups,
            'total' => $total,
            'pagesUrl' => PageResource::getUrl('index'),
        ];
    }

    /**
     * @return array<int, array{type: string, title: string, meta: string, url: string, badge: string|null, since: mixed}>
     */
    protected function waitingRows(User $user): array
    {
        $rows = [];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            $canApprove = $user->can($type['approve_permission']);

            foreach ($this->waitingRecordsForType($type) as $item) {
                /** @var Model $record */
                $record = $item['record'];

                if (! Gate::allows('view', $record)) {
                    continue;
                }

                $own = $item['submitter_id'] !== null && $item['submitter_id'] === $user->getKey();

                if (! $canApprove && ! $own) {
                    continue;
                }

                $rows[] = [
                    'type' => $type['singular'],
                    'title' => static::recordTitle($type, $record),
                    'meta' => $item['meta'],
                    'url' => static::recordEditUrl($type, $record),
                    'badge' => $own ? 'Submitted by you' : null,
                    'since' => $item['since'],
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => ($a['since'] ?? now()->addYear())->timestamp <=> ($b['since'] ?? now()->addYear())->timestamp);

        return $rows;
    }

    /**
     * Raw waiting items for one type, each with the record, the
     * submitter, and when the wait started. Oldest wait first is
     * applied by the caller after merging types.
     *
     * @return array<int, array{record: Model, meta: string, submitter_id: int|null, since: mixed}>
     */
    protected function waitingRecordsForType(array $type): array
    {
        $model = $type['model'];
        $column = $type['status_column'];
        $items = [];
        $seen = [];

        if ($type['workflow'] === 'review') {
            $pendingIds = static::pendingSubmissionIds($model);

            if ($pendingIds !== []) {
                foreach (static::baseQuery($model)
                    ->whereIn($column, [static::draftStatusValue($model), static::changedStatusValue($model)])
                    ->whereIn('id', $pendingIds)
                    ->get() as $record) {
                    $seen[$record->getKey()] = true;
                    $review = static::latestSubmittedReview($record);
                    $submitter = $review?->reviewer;
                    $since = $review?->created_at;

                    $items[] = [
                        'record' => $record,
                        'meta' => $this->waitingMeta('Submitted by', $submitter?->name, $since),
                        'submitter_id' => $submitter?->getKey(),
                        'since' => $since,
                    ];
                }
            }

            foreach ([
                static::draftStatusValue($model),
                static::changedStatusValue($model),
            ] as $status) {
                foreach (static::outdatedApprovalRecords($model, $column, $status) as $record) {
                    if (isset($seen[$record->getKey()])) {
                        continue;
                    }

                    $seen[$record->getKey()] = true;
                    $revision = static::latestRevisionFor($record);
                    $author = $revision?->author;
                    $since = $revision?->created_at ?? $record->updated_at;

                    $items[] = [
                        'record' => $record,
                        'meta' => $this->waitingMeta('Edited by', $author?->name, $since),
                        'submitter_id' => $author?->getKey(),
                        'since' => $since,
                    ];
                }
            }

            return $items;
        }

        foreach (static::baseQuery($model)
            ->whereIn($column, [static::draftStatusValue($model), static::changedStatusValue($model)])
            ->where(function ($query): void {
                $query->whereNull('approved_by')->orWhereNull('approved_at');
            })
            ->get() as $record) {
            $revision = static::latestRevisionFor($record);
            $author = $revision?->author;
            $since = $revision?->created_at ?? $record->updated_at;

            $items[] = [
                'record' => $record,
                'meta' => $this->waitingMeta('Edited by', $author?->name, $since),
                'submitter_id' => $author?->getKey(),
                'since' => $since,
            ];
        }

        return $items;
    }

    protected function waitingMeta(string $action, ?string $name, mixed $since): string
    {
        $meta = $name !== null ? "{$action} {$name}" : 'Waiting';

        if ($since !== null) {
            $meta .= ' · '.$since->diffForHumans();
        }

        return $meta;
    }

    /**
     * @return array<int, array{type: string, title: string, meta: string, url: string, badge: null, since: mixed}>
     */
    protected function readyRows(User $user): array
    {
        $rows = [];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            if (! $user->can($type['publish_permission'])) {
                continue;
            }

            foreach ($this->readyRecordsForType($type) as $record) {
                if (! Gate::allows('view', $record)) {
                    continue;
                }

                $rows[] = [
                    'type' => $type['singular'],
                    'title' => static::recordTitle($type, $record),
                    'meta' => 'Approved',
                    'url' => static::recordEditUrl($type, $record),
                    'badge' => null,
                    'since' => $record->updated_at,
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => ($a['since'] ?? now()->addYear())->timestamp <=> ($b['since'] ?? now()->addYear())->timestamp);

        return $rows;
    }

    /**
     * @return array<int, Model>
     */
    protected function readyRecordsForType(array $type): array
    {
        $model = $type['model'];
        $column = $type['status_column'];
        $records = [];

        if ($type['workflow'] === 'review') {
            $morph = (new $model)->getMorphClass();

            $approvedIds = ContentReview::query()
                ->where('reviewable_type', $morph)
                ->where('decision', ReviewDecision::Approved)
                ->distinct()
                ->pluck('reviewable_id')
                ->all();

            if ($approvedIds === []) {
                return [];
            }

            foreach (static::baseQuery($model)
                ->whereIn($column, [static::draftStatusValue($model), static::changedStatusValue($model)])
                ->whereIn('id', $approvedIds)
                ->get() as $record) {
                $summary = app(ReviewStatusResolver::class)->forRecord($record);

                if ($summary['status'] === ReviewStatusResolver::APPROVED && $summary['current']) {
                    $records[] = $record;
                }
            }

            return $records;
        }

        return static::baseQuery($model)
            ->where($column, static::draftStatusValue($model))
            ->whereNotNull('approved_by')
            ->whereNotNull('approved_at')
            ->get()
            ->all();
    }

    /**
     * Scheduled rows grouped by publish date, soonest first.
     *
     * @return array<int, array{label: string, rows: array<int, array{type: string, title: string, meta: string, url: string, badge: string|null}>}>
     */
    protected function scheduledDateGroups(User $user): array
    {
        $byDate = [];

        foreach (static::publishableTypes() as $type) {
            if (! static::canViewType($type['model'])) {
                continue;
            }

            foreach (static::baseQuery($type['model'])
                ->where($type['status_column'], static::scheduledStatusValue($type['model']))
                ->orderBy('published_at')
                ->get() as $record) {
                if (! Gate::allows('view', $record)) {
                    continue;
                }

                $date = $record->published_at;
                $key = $date !== null ? $date->toDateString() : 'no-date';
                $label = $date !== null ? $date->format('l, j F Y') : 'No publish date';

                $byDate[$key]['label'] = $label;
                $byDate[$key]['rows'][] = [
                    'type' => $type['singular'],
                    'title' => static::recordTitle($type, $record),
                    'meta' => $date !== null ? 'Publishes '.$date->format('H:i') : 'No publish date set',
                    'url' => static::recordEditUrl($type, $record),
                    'badge' => match (static::readinessGroupFor($record, $user)) {
                        'ready' => 'Ready',
                        'needs_approval' => 'Needs approval',
                        default => 'Blocked',
                    },
                ];
            }
        }

        ksort($byDate);

        return array_values($byDate);
    }
}
