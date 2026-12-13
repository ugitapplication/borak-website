<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Enums\ReviewDecision;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\GovernanceContents\GovernanceContentResource;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Committee;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewStatusResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Shared queue logic for the work-first dashboard widgets.
 *
 * Role-awareness: every count and row is built only from content types
 * the signed-in user may view. The view policies are uniform per type
 * (view() checks the same permission as viewAny()), so a per-type
 * viewAny gate is exactly equivalent to per-record view checks; the
 * per-record loops below still check Gate::allows('view', $record)
 * as a belt-and-braces guard.
 */
trait HasWorkQueue
{
    /**
     * The six publishable types, in dashboard order.
     *
     * @return array<int, array{model: class-string<Model>, resource: class-string, label: string, singular: string, title_column: string, status_column: string, filter: string, workflow: string, approve_permission: string, publish_permission: string}>
     */
    protected static function publishableTypes(): array
    {
        return [
            [
                'model' => Page::class,
                'resource' => PageResource::class,
                'label' => 'Pages',
                'singular' => 'Page',
                'title_column' => 'title',
                'status_column' => 'status',
                'filter' => 'status',
                'workflow' => 'review',
                'approve_permission' => Permissions::PAGES_APPROVE,
                'publish_permission' => Permissions::PAGES_PUBLISH,
            ],
            [
                'model' => Project::class,
                'resource' => ProjectResource::class,
                'label' => 'Projects',
                'singular' => 'Project',
                'title_column' => 'name',
                'status_column' => 'publication_status',
                'filter' => 'publication_status',
                'workflow' => 'review',
                'approve_permission' => Permissions::PROJECTS_APPROVE,
                'publish_permission' => Permissions::PROJECTS_PUBLISH,
            ],
            [
                'model' => Person::class,
                'resource' => PersonResource::class,
                'label' => 'People',
                'singular' => 'Leadership record',
                'title_column' => 'name',
                'status_column' => 'publication_status',
                'filter' => 'publication_status',
                'workflow' => 'review',
                'approve_permission' => Permissions::PEOPLE_APPROVE,
                'publish_permission' => Permissions::PEOPLE_PUBLISH,
            ],
            [
                'model' => InvestorDocument::class,
                'resource' => InvestorDocumentResource::class,
                'label' => 'Investor documents',
                'singular' => 'Investor document',
                'title_column' => 'title',
                'status_column' => 'publication_status',
                'filter' => 'publication_status',
                'workflow' => 'flag',
                'approve_permission' => Permissions::INVESTOR_DOCUMENTS_APPROVE,
                'publish_permission' => Permissions::INVESTOR_DOCUMENTS_PUBLISH,
            ],
            [
                'model' => Committee::class,
                'resource' => CommitteeResource::class,
                'label' => 'Committees',
                'singular' => 'Committee',
                'title_column' => 'name',
                'status_column' => 'publication_status',
                'filter' => 'publication_status',
                'workflow' => 'flag',
                'approve_permission' => Permissions::COMMITTEES_APPROVE,
                'publish_permission' => Permissions::COMMITTEES_PUBLISH,
            ],
            [
                'model' => GovernanceContent::class,
                'resource' => GovernanceContentResource::class,
                'label' => 'Governance pages',
                'singular' => 'Governance page',
                'title_column' => 'title',
                'status_column' => 'publication_status',
                'filter' => 'publication_status',
                'workflow' => 'flag',
                'approve_permission' => Permissions::GOVERNANCE_CONTENTS_APPROVE,
                'publish_permission' => Permissions::GOVERNANCE_CONTENTS_PUBLISH,
            ],
        ];
    }

    protected static function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected static function canViewType(string $modelClass): bool
    {
        return Gate::allows('viewAny', $modelClass);
    }

    /**
     * List URL for a resource, optionally pre-filtered by its status filter.
     *
     * Filament list pages bind their filters to the `filters` URL key
     * (ListRecords carries #[Url(as: 'filters')]); the old `tableFilters`
     * key is silently ignored, so links built with it never filtered.
     */
    protected static function listUrl(string $resourceClass, ?string $filter = null, ?string $filterValue = null): string
    {
        if ($filter === null || $filterValue === null) {
            return $resourceClass::getUrl('index');
        }

        return $resourceClass::getUrl('index', [
            'filters' => [$filter => ['value' => $filterValue]],
        ]);
    }

    /**
     * Edit URL for one record.
     */
    protected static function recordEditUrl(array $type, Model $record): string
    {
        return $type['resource']::getUrl('edit', ['record' => $record]);
    }

    protected static function recordTitle(array $type, Model $record): string
    {
        // Governance pages have no title column: the page itself (Code
        // of Conduct, Compliance) is the title.
        if ($record instanceof GovernanceContent) {
            return $record->page->label();
        }

        return (string) ($record->{$type['title_column']} ?? $type['singular']);
    }

    protected static function draftStatusValue(string $modelClass): PageStatus|PublicationStatus
    {
        return $modelClass === Page::class ? PageStatus::Draft : PublicationStatus::Draft;
    }

    protected static function scheduledStatusValue(string $modelClass): PageStatus|PublicationStatus
    {
        return $modelClass === Page::class ? PageStatus::Scheduled : PublicationStatus::Scheduled;
    }

    protected static function publishedStatusValue(string $modelClass): PageStatus|PublicationStatus
    {
        return $modelClass === Page::class ? PageStatus::Published : PublicationStatus::Published;
    }

    protected static function changedStatusValue(string $modelClass): PageStatus|PublicationStatus
    {
        return $modelClass === Page::class ? PageStatus::Changed : PublicationStatus::Changed;
    }

    /**
     * "Awaiting approval" count for a review-workflow type restricted to
     * one status: records with that status whose latest review decision
     * is a pending submission, or whose approval no longer matches the
     * content. The nav badges use awaitingReviewCount() (draft +
     * Changed); the dashboard widgets split the same queue by status.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected static function reviewAwaitingCountForStatus(string $modelClass, string $statusColumn, PageStatus|PublicationStatus $status, bool $respectView = true): int
    {
        $pendingIds = static::pendingSubmissionIds($modelClass);

        $pending = $pendingIds === []
            ? 0
            : static::baseQuery($modelClass)
                ->where($statusColumn, $status)
                ->whereIn('id', $pendingIds)
                ->count();

        return $pending + static::outdatedApprovalCount($modelClass, $statusColumn, $status, $respectView);
    }

    /**
     * "Awaiting approval" count for a maker-checker type restricted to
     * one status: records with that status that have no approval
     * stamped. The nav badges use awaitingApprovalCount() (draft +
     * Changed); the dashboard widgets split the same queue by status.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected static function flagAwaitingCountForStatus(string $modelClass, string $statusColumn, PublicationStatus $status): int
    {
        return static::baseQuery($modelClass)
            ->where($statusColumn, $status)
            ->where(function ($query): void {
                $query->whereNull('approved_by')->orWhereNull('approved_at');
            })
            ->count();
    }

    /**
     * Global "awaiting review" count for a review-workflow type, using the
     * one definition the nav badges and the dashboard widget share
     * (audit §6.2): a Draft with a pending submission, or a Draft or
     * Changed record whose approval no longer matches the content.
     * Global — never per-user — so a badge and a widget can never
     * disagree about the same queue. The widget's own per-type counts
     * reuse the same definition (see DraftsAwaitingApprovalWidget).
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function awaitingReviewCount(string $modelClass, string $statusColumn): int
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
            + static::outdatedApprovalCount($modelClass, $statusColumn, $draftStatus, false)
            + static::outdatedApprovalCount($modelClass, $statusColumn, static::changedStatusValue($modelClass), false);
    }

    /**
     * Global "awaiting approval" count for a maker-checker type, using the
     * one definition the nav badges and the dashboard widget share
     * (audit §6.2): a Draft or Changed record with no approval stamped.
     * Global — never per-user.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function awaitingApprovalCount(string $modelClass, string $statusColumn): int
    {
        return static::baseQuery($modelClass)
            ->whereIn($statusColumn, [PublicationStatus::Draft, PublicationStatus::Changed])
            ->where(function ($query): void {
                $query->whereNull('approved_by')->orWhereNull('approved_at');
            })
            ->count();
    }

    /**
     * Ids of records whose latest review decision is Submitted — the same
     * definition as ContentReview::awaitingReviewCountFor(), but as ids so
     * callers can intersect with a status.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<int, int>
     */
    protected static function pendingSubmissionIds(string $modelClass): array
    {
        $morph = (new $modelClass)->getMorphClass();

        return ContentReview::query()
            ->where('reviewable_type', $morph)
            ->where('decision', ReviewDecision::Submitted)
            ->whereIn('id', function ($query) use ($morph): void {
                $query->selectRaw('max(id)')
                    ->from('content_reviews')
                    ->where('reviewable_type', $morph)
                    ->groupBy('reviewable_id');
            })
            ->pluck('reviewable_id')
            ->all();
    }

    /**
     * How many records with the given status have an approval that no
     * longer matches the current content: the latest review decision is
     * Approved, but the approved revision's fingerprint differs from the
     * live content. Uses ReviewStatusResolver, the same check the
     * Publishing status panel shows as "Approval outdated".
     *
     * @param  class-string<Model>  $modelClass
     */
    protected static function outdatedApprovalCount(string $modelClass, string $statusColumn, PageStatus|PublicationStatus $status, bool $respectView = true): int
    {
        $count = 0;

        foreach (static::outdatedApprovalRecords($modelClass, $statusColumn, $status, $respectView) as $record) {
            $count++;
        }

        return $count;
    }

    /**
     * Records with the given status whose approval no longer matches the
     * current content: the latest review decision is Approved, but the
     * approved revision's fingerprint differs from the live content.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<int, Model>
     */
    protected static function outdatedApprovalRecords(string $modelClass, string $statusColumn, PageStatus|PublicationStatus $status, bool $respectView = true): array
    {
        $morph = (new $modelClass)->getMorphClass();

        $approvedIds = ContentReview::query()
            ->where('reviewable_type', $morph)
            ->where('decision', ReviewDecision::Approved)
            ->distinct()
            ->pluck('reviewable_id')
            ->all();

        if ($approvedIds === []) {
            return [];
        }

        $records = [];

        /** @var Page|Project|Person $record */
        foreach ($modelClass::query()->where($statusColumn, $status)->whereIn('id', $approvedIds)->get() as $record) {
            if ($respectView && ! Gate::allows('view', $record)) {
                continue;
            }

            $summary = app(ReviewStatusResolver::class)->forRecord($record);

            if ($summary['status'] === ReviewStatusResolver::APPROVED && ! $summary['current']) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /**
     * Whether the record's approval gate is satisfied for publication,
     * using the existing gates and no new approval logic:
     * - review types: ReviewIntegrity::publicationAllowed() — ungated
     *   unless the record requires review (flag on), in which case the
     *   current content must exactly match an approval;
     * - flag types: an approval is stamped, or the signed-in user holds
     *   the approve permission (their publish IS the approval).
     */
    protected static function approvalOk(Model $record, User $user): bool
    {
        if ($record instanceof Page || $record instanceof Project || $record instanceof Person) {
            return app(ReviewIntegrity::class)->publicationAllowed($record);
        }

        if ($record instanceof InvestorDocument || $record instanceof Committee || $record instanceof GovernanceContent) {
            return $record->isApproved() || $user->can(self::approvePermissionFor($record));
        }

        return true;
    }

    protected static function approvePermissionFor(InvestorDocument|Committee|GovernanceContent $record): string
    {
        return match (true) {
            $record instanceof InvestorDocument => Permissions::INVESTOR_DOCUMENTS_APPROVE,
            $record instanceof Committee => Permissions::COMMITTEES_APPROVE,
            default => Permissions::GOVERNANCE_CONTENTS_APPROVE,
        };
    }

    /**
     * @param  array<int, string>  $parts  e.g. ['2 pages', '1 project']
     */
    protected static function breakdown(array $parts): string
    {
        return implode(' · ', $parts);
    }

    /**
     * @return Builder<Model>
     */
    protected static function baseQuery(string $modelClass): Builder
    {
        return $modelClass::query();
    }

    /**
     * The latest Submitted review decision for one record, or null when
     * the record was never submitted. The reviewer of a Submitted
     * decision is the person who submitted it.
     */
    protected static function latestSubmittedReview(Model $record): ?ContentReview
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->where('decision', ReviewDecision::Submitted)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * The latest revision snapshot for one record, or null when no
     * revision was ever recorded (e.g. a record created by a seeder).
     * Its author is the person who last touched the record.
     */
    protected static function latestRevisionFor(Model $record): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('revisionable_type', $record->getMorphClass())
            ->where('revisionable_id', $record->getKey())
            ->orderByDesc('revision_number')
            ->first();
    }

    /**
     * What stands between a scheduled record and going live:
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
     * @return 'ready'|'needs_approval'|'blocked'
     */
    protected static function readinessGroupFor(Model $record, User $user): string
    {
        if (! static::approvalOk($record, $user)) {
            return 'needs_approval';
        }

        $blockers = app(PublicationService::class)->readiness($record, $user);

        return $blockers === [] ? 'ready' : 'blocked';
    }
}
