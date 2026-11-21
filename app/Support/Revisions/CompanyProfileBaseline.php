<?php

namespace App\Support\Revisions;

use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use Illuminate\Support\Facades\DB;

/**
 * Establishes the safe baseline revision for a company profile that already
 * existed when revision governance was introduced.
 *
 * The baseline is an immutable snapshot only. It deliberately records no
 * approval: existing live content keeps rendering because publication is
 * tracked separately, but any later content change still requires a fresh
 * maker-checker approval before it can be published again.
 */
final class CompanyProfileBaseline
{
    public const SUMMARY = 'Baseline snapshot established when revision governance was introduced.';

    public function ensure(CompanyProfile $profile): ?ContentRevision
    {
        return DB::transaction(function () use ($profile): ?ContentRevision {
            $profile->newQuery()->whereKey($profile->getKey())->lockForUpdate()->first();

            $existing = ContentRevision::query()
                ->where('revisionable_type', $profile->getMorphClass())
                ->where('revisionable_id', $profile->getKey())
                ->orderByDesc('revision_number')
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $snapshot = ContentSnapshotFactory::forCompanyProfile($profile);

            return ContentRevision::query()->create([
                'revisionable_type' => $profile->getMorphClass(),
                'revisionable_id' => $profile->getKey(),
                'revision_number' => 1,
                'snapshot' => $snapshot,
                'fingerprint' => ContentFingerprint::of($snapshot),
                // No human author exists for a pre-governance record.
                'author_id' => null,
                'summary' => self::SUMMARY,
                'origin' => ContentRevision::ORIGIN_CREATE,
                'created_at' => $profile->created_at ?? now(),
            ]);
        });
    }
}
