<?php

namespace App\Support\Revisions;

use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Appends immutable revisions for a record.
 *
 * Unchanged content (identical fingerprint) produces no new revision, so
 * routine saves do not bloat history. Restoration always yields a new
 * revision, as does every review submission that carries new content.
 * Numbering is serialized per record via a row lock, and callers are
 * expected to run inside their own transaction (this method joins it).
 */
final class ContentRevisionRecorder
{
    /**
     * @param  Page|Project|Person|CompanyProfile  $record  Persisted record, post-save.
     * @param  'create'|'save'|'restore'|'review_submission'  $origin
     * @param  string|null  $branchId  Draft branch uuid (origin 'save' only)
     * @param  int|null  $baseRevisionId  Canonical baseline revision id
     */
    public function record(
        Page|Project|Person|CompanyProfile $record,
        User $actor,
        ?string $summary = null,
        string $origin = ContentRevision::ORIGIN_SAVE,
        ?string $branchId = null,
        ?int $baseRevisionId = null,
    ): ?ContentRevision {
        return DB::transaction(function () use ($record, $actor, $summary, $origin, $branchId, $baseRevisionId): ?ContentRevision {
            // Serialize concurrent writers for this record so revision
            // numbers stay unique and gap-free.
            $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->first();

            $snapshotFactory = new ContentSnapshotFactory;
            $snapshot = $snapshotFactory->forRecord($record);
            $fingerprint = ContentFingerprint::of($snapshot);

            $latest = ContentRevision::query()
                ->where('revisionable_type', $record->getMorphClass())
                ->where('revisionable_id', $record->getKey())
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->first();

            $unchanged = $latest !== null && $latest->fingerprint === $fingerprint;

            if ($unchanged && $origin !== ContentRevision::ORIGIN_RESTORE) {
                return null;
            }

            return ContentRevision::query()->create([
                'revisionable_type' => $record->getMorphClass(),
                'revisionable_id' => $record->getKey(),
                'revision_number' => ($latest?->revision_number ?? 0) + 1,
                'snapshot' => $snapshot,
                'fingerprint' => $fingerprint,
                'author_id' => $actor->getKey(),
                'summary' => self::cleanSummary($summary),
                'origin' => $origin,
                'branch_id' => $branchId,
                'base_revision_id' => $baseRevisionId,
                'created_at' => now(),
            ]);
        });
    }

    private static function cleanSummary(?string $summary): ?string
    {
        if ($summary === null) {
            return null;
        }

        $summary = trim(preg_replace('/\s+/', ' ', $summary) ?? '');

        if ($summary === '') {
            return null;
        }

        return mb_substr($summary, 0, 500);
    }
}
