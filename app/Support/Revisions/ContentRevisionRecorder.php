<?php

namespace App\Support\Revisions;

use App\Models\Committee;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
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
     * @param  Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice  $record  Persisted record, post-save.
     * @param  'create'|'save'|'restore'|'review_submission'  $origin
     * @param  string|null  $branchId  Draft branch uuid (origin 'save' only)
     * @param  int|null  $baseRevisionId  Canonical baseline revision id
     */
    public function record(
        Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice $record,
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

    /**
     * Append a revision built from an explicit snapshot — the pending
     * edits of a live record, which the live row must not carry yet.
     *
     * Returns null when the snapshot matches the live content (nothing
     * is actually pending), and returns the existing pending revision
     * when the same pending content was already recorded, so repeated
     * saves of unchanged edits do not bloat history.
     *
     * @param  Page|Project|Person|Committee|InvestorDocument|GovernanceContent|PopupNotice  $record
     * @param  array<string, mixed>  $snapshot
     */
    public function recordSnapshot(
        Model $record,
        User $actor,
        array $snapshot,
        ?string $summary = null,
        string $origin = ContentRevision::ORIGIN_PENDING,
    ): ?ContentRevision {
        return DB::transaction(function () use ($record, $actor, $snapshot, $summary, $origin): ?ContentRevision {
            // The live snapshot must be read from the database, not from
            // the in-memory record: Filament dehydrates relationship
            // fields onto the record instance (a BelongsTo select
            // associates/dissociates in memory) before the save runs, so
            // the instance can already carry the pending edits. Comparing
            // against it would call a real change "unchanged" and the
            // pending revision would never be recorded.
            $liveRecord = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->first() ?? $record;

            $fingerprint = ContentFingerprint::of($snapshot);

            $liveFingerprint = ContentFingerprint::of(
                (new ContentSnapshotFactory)->forRecord($liveRecord),
            );

            if ($fingerprint === $liveFingerprint) {
                return null;
            }

            $latest = ContentRevision::query()
                ->where('revisionable_type', $record->getMorphClass())
                ->where('revisionable_id', $record->getKey())
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->first();

            $latestPending = ContentRevision::query()
                ->where('revisionable_type', $record->getMorphClass())
                ->where('revisionable_id', $record->getKey())
                ->where('origin', ContentRevision::ORIGIN_PENDING)
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->first();

            if ($latestPending !== null && $latestPending->fingerprint === $fingerprint) {
                return $latestPending;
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
                'branch_id' => null,
                'base_revision_id' => null,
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
