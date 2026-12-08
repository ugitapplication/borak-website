<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\CompanyProfile;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Support\Revisions\PendingChanges;

/**
 * Derives the current review status of a record from its immutable review
 * event log, and tells whether the live content still matches the latest
 * relevant revision (submitted or approved).
 *
 * @phpstan-type ReviewStatusSummary array{
 *     status: string,
 *     label: string,
 *     current: bool,
 *     submitted_revision: int|null,
 *     approved_revision: int|null,
 * }
 */
final class ReviewStatusResolver
{
    public const DRAFT = 'draft';

    public const IN_REVIEW = 'in_review';

    public const CHANGES_REQUESTED = 'changes_requested';

    public const APPROVED = 'approved';

    /**
     * @return ReviewStatusSummary
     */
    public function forRecord(Page|Project|Person|CompanyProfile $record): array
    {
        $events = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->with('revision')
            ->latest('id')
            ->get();

        if ($events->isEmpty()) {
            return [
                'status' => self::DRAFT,
                'label' => 'Not submitted for review',
                'current' => true,
                'submitted_revision' => null,
                'approved_revision' => null,
            ];
        }

        $fingerprint = self::fingerprint($record);
        $latest = $events->first();

        $approved = $events->firstWhere('decision', ReviewDecision::Approved);
        $submitted = $events->firstWhere('decision', ReviewDecision::Submitted);

        $status = match ($latest->decision) {
            ReviewDecision::Submitted => self::IN_REVIEW,
            ReviewDecision::Approved => self::APPROVED,
            ReviewDecision::ChangesRequested => self::CHANGES_REQUESTED,
            ReviewDecision::Withdrawn => self::DRAFT,
        };

        $reference = $latest->decision === ReviewDecision::ChangesRequested
            ? ($submitted?->revision ?? $latest->revision)
            : $latest->revision;

        return [
            'status' => $status,
            'label' => match ($status) {
                self::IN_REVIEW => 'In review',
                self::APPROVED => 'Approved',
                self::CHANGES_REQUESTED => 'Changes requested',
                default => 'Not submitted for review',
            },
            'current' => $reference !== null && $reference->fingerprint === $fingerprint,
            'submitted_revision' => $submitted?->revision?->revision_number,
            'approved_revision' => $approved?->revision?->revision_number,
        ];
    }

    /**
     * The fingerprint that counts: the pending edits while the record is
     * Changed, otherwise the live content — so the panel reports whether
     * the content the editor is looking at matches the latest review.
     */
    private static function fingerprint(Page|Project|Person|CompanyProfile $record): string
    {
        return PendingChanges::effectiveFingerprint($record);
    }
}
