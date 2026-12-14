<?php

namespace App\Support\Revisions;

use App\Models\Committee;
use App\Models\ContentRevision;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\LeadershipGroup;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the pending edits of a live (Changed) record. A record is
 * Changed exactly when it is still live AND a pending revision holds
 * edits that differ from the live content. Every consumer gates on the
 * record's status: a pending revision left behind by an unpublish is
 * inert history, never the current draft.
 */
final class PendingChanges
{
    public static function pendingRevisionFor(Model $record): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('revisionable_type', $record->getMorphClass())
            ->where('revisionable_id', $record->getKey())
            ->where('origin', ContentRevision::ORIGIN_PENDING)
            ->orderByDesc('revision_number')
            ->first();
    }

    public static function hasPendingChanges(Model $record): bool
    {
        if (! method_exists($record, 'isChanged') || ! $record->isChanged()) {
            return false;
        }

        $pending = self::pendingRevisionFor($record);

        if ($pending === null) {
            return false;
        }

        return $pending->fingerprint !== self::liveFingerprint($record);
    }

    /**
     * The snapshot that counts for approval matching: the pending
     * snapshot while the record is Changed, otherwise the live one.
     *
     * @return array<string, mixed>
     */
    public static function effectiveSnapshot(Model $record): array
    {
        $pending = self::pendingRevisionFor($record);

        if ($pending !== null && method_exists($record, 'isChanged') && $record->isChanged()) {
            return is_array($pending->snapshot) ? $pending->snapshot : [];
        }

        return ContentSnapshotFactory::forRecord($record);
    }

    public static function effectiveFingerprint(Model $record): string
    {
        return ContentFingerprint::of(self::effectiveSnapshot($record));
    }

    public static function liveFingerprint(Model $record): string
    {
        return ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));
    }

    /**
     * Overlay the pending snapshot onto form data that was filled from
     * the live record, so the editor reopens their unpublished edits
     * instead of the live content. Returns $data unchanged when there
     * is nothing pending.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function formDataFor(Model $record, array $data): array
    {
        return match (true) {
            $record instanceof Page => self::formDataForPage($record, $data),
            $record instanceof Project => self::formDataForProject($record, $data),
            $record instanceof Person => self::formDataForPerson($record, $data),
            $record instanceof Committee => self::formDataForCommittee($record, $data),
            $record instanceof InvestorDocument => self::formDataForInvestorDocument($record, $data),
            $record instanceof GovernanceContent => self::formDataForGovernanceContent($record, $data),
            $record instanceof PopupNotice => self::formDataForPopupNotice($record, $data),
            default => $data,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function pendingSnapshot(Model $record): ?array
    {
        if (! method_exists($record, 'isChanged') || ! $record->isChanged()) {
            return null;
        }

        $pending = self::pendingRevisionFor($record);

        if ($pending === null || ! is_array($pending->snapshot)) {
            return null;
        }

        return $pending->snapshot;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForPage(Page $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        $data['title'] = $snapshot['title'] ?? $data['title'];
        $data['slug'] = $snapshot['slug'] ?? $data['slug'];
        $data['excerpt'] = $snapshot['excerpt'] ?? null;
        $data['content'] = $snapshot['content'] ?? null;
        $data['content_type'] = $snapshot['content_type'] ?? $data['content_type'];
        $data['template'] = $snapshot['template'] ?? null;
        $data['meta_title'] = $snapshot['seo']['meta_title'] ?? null;
        $data['meta_description'] = $snapshot['seo']['meta_description'] ?? null;
        $data['canonical_url'] = $snapshot['seo']['canonical_url'] ?? null;

        if (($snapshot['content_type'] ?? null) === Page::CONTENT_TYPE_BLOCKS) {
            $data['blocks'] = collect($snapshot['blocks'] ?? [])
                ->map(fn (array $block): array => [
                    'type' => $block['block_type'],
                    'data' => array_merge(
                        [
                            '_key' => $block['uuid'],
                            '_label' => $block['label'] ?? null,
                            '_enabled' => (bool) ($block['is_enabled'] ?? true),
                        ],
                        is_array($block['config'] ?? null) ? $block['config'] : [],
                    ),
                ])
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForProject(Project $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        foreach ($snapshot['fields'] ?? [] as $key => $value) {
            $data[$key] = $value;
        }

        $data['category_id'] = $snapshot['category']['id'] ?? null;
        $data['seo_title'] = $snapshot['seo']['seo_title'] ?? null;
        $data['seo_description'] = $snapshot['seo']['seo_description'] ?? null;
        $data['canonical_url'] = $snapshot['seo']['canonical_url'] ?? null;

        $data['amenities'] = collect($snapshot['amenities'] ?? [])
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();

        $media = $snapshot['media'] ?? [];
        $data['cover'] = ! empty($media[Project::MEDIA_FIELD_COVER])
            ? (string) $media[Project::MEDIA_FIELD_COVER][0]
            : null;

        foreach ([Project::MEDIA_FIELD_GALLERY, Project::MEDIA_FIELD_FLOOR_PLANS] as $field) {
            $data[$field] = collect($media[$field] ?? [])
                ->map(static fn (mixed $id): array => ['media_id' => (string) $id])
                ->all();
        }

        foreach ([Project::MEDIA_FIELD_BROCHURES, Project::MEDIA_FIELD_DOCUMENTS] as $field) {
            $data[$field] = collect($media[$field] ?? [])
                ->map(static fn (mixed $id): string => (string) $id)
                ->all();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForPerson(Person $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        $fields = $snapshot['fields'] ?? [];
        $data['name'] = $fields['name'] ?? $data['name'];
        $data['position_title'] = $fields['position_title'] ?? null;
        $data['bio'] = $fields['bio'] ?? null;
        $data['display_order'] = $fields['display_order'] ?? $data['display_order'];
        $data['representing'] = $fields['representing'] ?? null;
        $data['credentials'] = $fields['credentials'] ?? null;
        $data['message'] = $fields['message'] ?? null;
        $data['appointed_on'] = $fields['appointed_on'] ?? null;
        $data['other_appointments'] = $fields['other_appointments'] ?? null;
        $data['photo_media_id'] = ! empty($snapshot['media']['photo'])
            ? (int) $snapshot['media']['photo'][0]
            : null;
        $data['message_document_media_id'] = ! empty($snapshot['media']['message_document'])
            ? (int) $snapshot['media']['message_document'][0]
            : null;

        if (isset($snapshot['memberships'])) {
            $data['memberships'] = $snapshot['memberships'];
        } elseif (($fields['leadership_type'] ?? null) !== null) {
            // Single team, no designation: the snapshot carries no
            // memberships key (conditional-key rule), but the primary
            // team may still have changed — rebuild the one row from
            // the pending primary slug so the form shows the pending
            // team instead of the live one. Without this, saving the
            // form untouched would silently drop the team change.
            $livePrimary = $record->primaryGroup();

            if ($livePrimary?->slug !== $fields['leadership_type']) {
                $group = LeadershipGroup::query()
                    ->where('slug', $fields['leadership_type'])
                    ->first();

                if ($group !== null) {
                    $rows = $record->groups->map(static fn ($membership): array => [
                        'leadership_group_id' => (int) $membership->getKey(),
                        'designation' => $membership->pivot->designation ?? null,
                        'display_order' => (int) ($membership->pivot->display_order ?? 0),
                        'is_primary' => (bool) ($membership->pivot->is_primary ?? false),
                    ])->values()->all();

                    if (count($rows) === 1) {
                        $rows[0]['leadership_group_id'] = (int) $group->getKey();
                        $rows[0]['is_primary'] = true;
                        $data['memberships'] = $rows;
                    }
                }
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForCommittee(Committee $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        foreach ($snapshot['fields'] ?? [] as $key => $value) {
            $data[$key] = $value;
        }

        // The snapshot stores the chair as a member row, but the form
        // keeps the chair apart: the title comes from the Chair title
        // field and the chair never appears in the members list.
        $chairId = $snapshot['fields']['chair_person_id'] ?? $record->chair_person_id;
        $chairId = is_numeric($chairId) ? (int) $chairId : null;
        $chairTitle = 'Chairperson';
        $members = [];

        foreach ($snapshot['members'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $personId = is_numeric($row['person_id'] ?? null) ? (int) $row['person_id'] : null;

            if ($personId === null) {
                continue;
            }

            if ($chairId !== null && $personId === $chairId) {
                $chairTitle = filled($row['role'] ?? null) ? (string) $row['role'] : 'Chairperson';

                continue;
            }

            $row['role'] = filled($row['role'] ?? null) ? (string) $row['role'] : 'Member';
            $members[] = $row;
        }

        $data['chair_title'] = $chairTitle;
        $data['members'] = $members;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForInvestorDocument(InvestorDocument $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        foreach ($snapshot['fields'] ?? [] as $key => $value) {
            $data[$key] = $value;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForGovernanceContent(GovernanceContent $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        foreach ($snapshot['fields'] ?? [] as $key => $value) {
            $data[$key] = $value;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function formDataForPopupNotice(PopupNotice $record, array $data): array
    {
        $snapshot = self::pendingSnapshot($record);

        if ($snapshot === null) {
            return $data;
        }

        foreach ($snapshot['fields'] ?? [] as $key => $value) {
            $data[$key] = $value;
        }

        return $data;
    }
}
