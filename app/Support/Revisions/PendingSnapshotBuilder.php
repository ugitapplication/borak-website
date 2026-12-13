<?php

namespace App\Support\Revisions;

use App\Enums\GovernanceContentPage;
use App\Enums\LandAreaUnit;
use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\LeadershipGroup;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Projects\ProjectLandmarks;
use App\Support\Projects\ProjectMediaReferenceExtractor;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Projects\ProjectUnitTypes;
use Illuminate\Database\Eloquent\Model;

/**
 * Builds the snapshot a pending revision carries: the live snapshot of
 * the record, overlaid with the editor's normalized form data.
 *
 * Starting from the live snapshot (instead of building from the form
 * alone) keeps everything the form does not touch — block design and
 * parentage, the stored media reference order, the untouched columns —
 * exactly as it is live, so a pending snapshot that matches the live
 * snapshot means "no content change" and publishes to the identical
 * fingerprint.
 *
 * Every value is normalized with the same rules the live snapshot and
 * the model's sync methods use, so the fingerprint of a published
 * pending revision equals the fingerprint of the live record afterwards.
 */
final class PendingSnapshotBuilder
{
    /**
     * @param  array<string, mixed>  $data  Normalized form data (the trait's normalize* output).
     * @param  array<string, mixed>  $extra  Type-specific payloads: Page => ['blocks' => list|null], Project => ['media' => array, 'amenities' => list].
     * @return array<string, mixed>
     */
    public static function forRecord(Model $record, array $data, array $extra = []): array
    {
        return match (true) {
            $record instanceof Page => self::forPage($record, $data, $extra['blocks'] ?? null),
            $record instanceof Project => self::forProject($record, $data, $extra['media'] ?? [], $extra['amenities'] ?? []),
            $record instanceof Person => self::forPerson($record, $data),
            $record instanceof Committee => self::forCommittee($record, $data),
            $record instanceof InvestorDocument => self::forInvestorDocument($record, $data),
            $record instanceof GovernanceContent => self::forGovernanceContent($record, $data),
            $record instanceof PopupNotice => self::forPopupNotice($record, $data),
            default => throw new \InvalidArgumentException('Unsupported record type for pending snapshots: '.get_class($record)),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>|null  $blockRows  Validated block rows from extractBlocksPayload, or null when no blocks payload was submitted (live blocks are kept).
     * @return array<string, mixed>
     */
    public static function forPage(Page $page, array $data, ?array $blockRows): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($page);

        $snapshot['title'] = $data['title'] ?? $snapshot['title'];
        $snapshot['slug'] = $data['slug'] ?? $snapshot['slug'];
        $snapshot['excerpt'] = $data['excerpt'] ?? null;
        $snapshot['content'] = $data['content'] ?? null;
        $snapshot['content_type'] = $data['content_type'] ?? $snapshot['content_type'];
        $snapshot['template'] = $data['template'] ?? null;
        $snapshot['seo'] = [
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
        ];

        if ($snapshot['content_type'] === Page::CONTENT_TYPE_BLOCKS) {
            $blocks = $blockRows === null
                ? ($snapshot['blocks'] ?? [])
                : self::mergeBlockRows($snapshot['blocks'] ?? [], $blockRows);
            $snapshot['blocks'] = $blocks;
        } else {
            $snapshot['blocks'] = null;
            $blocks = [];
        }

        $mediaIds = array_values(array_unique(array_merge(
            ContentSnapshotFactory::htmlMediaIds((string) ($snapshot['content'] ?? '')),
            ContentSnapshotFactory::blockMediaIds($blocks),
        )));
        sort($mediaIds);
        $snapshot['media_ids'] = $mediaIds;

        return $snapshot;
    }

    /**
     * Merge validated form blocks over the live blocks by uuid. A form
     * row replaces the form-controlled keys of its live row and keeps
     * the live design and parentage, which the form never touches; a
     * new uuid is appended as a fresh row.
     *
     * @param  list<array<string, mixed>>  $liveBlocks
     * @param  list<array<string, mixed>>  $blockRows
     * @return list<array<string, mixed>>
     */
    private static function mergeBlockRows(array $liveBlocks, array $blockRows): array
    {
        $byUuid = [];

        foreach ($liveBlocks as $block) {
            $byUuid[(string) ($block['uuid'] ?? '')] = $block;
        }

        foreach ($blockRows as $row) {
            $uuid = (string) ($row['uuid'] ?? '');

            if ($uuid === '') {
                continue;
            }

            $live = $byUuid[$uuid] ?? null;

            $byUuid[$uuid] = [
                'block_type' => (string) $row['block_type'],
                'uuid' => $uuid,
                'parent_uuid' => $live['parent_uuid'] ?? null,
                'sort_order' => (int) $row['sort_order'],
                'schema_version' => (int) $row['schema_version'],
                'config' => is_array($row['config'] ?? null) ? $row['config'] : [],
                'design' => $live['design'] ?? null,
                'label' => $row['label'] ?? null,
                'is_enabled' => (bool) ($row['is_enabled'] ?? true),
            ];
        }

        // Rows the form dropped are gone: the form payload is the whole
        // block tree, so anything not in it was deleted in the editor.
        $uuids = array_map(static fn (array $row): string => (string) ($row['uuid'] ?? ''), $blockRows);
        $merged = array_values(array_intersect_key($byUuid, array_flip($uuids)));

        // Deterministic order: the live query orders by sort_order, and
        // the payload rows already carry sequential sort orders.
        usort($merged, static fn (array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $mediaSelections  Raw picker selections per media field.
     * @param  list<mixed>  $amenitySelections  Raw amenity selection values.
     * @return array<string, mixed>
     */
    public static function forProject(Project $project, array $data, array $mediaSelections, array $amenitySelections): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($project);

        foreach ($snapshot['fields'] as $key => $value) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $snapshot['fields'][$key] = self::projectFieldValue($key, $data[$key]);
        }

        // Conditionally tracked fields may be absent from the live
        // snapshot (their live value is the default): add them when
        // the submitted value is set. A field that was set live and
        // is now cleared stays in the snapshot as its cleared value
        // (null, false, or Apartment for type), so reopening the form
        // shows it empty instead of the stale live value — and saving
        // the form untouched keeps the clear instead of silently
        // reverting it. A field that was never set stays out entirely,
        // so saving untouched still means "no pending changes".
        // Keys the form did not submit (a hidden tab) are left
        // exactly as they are live.
        foreach (self::projectConditionalFields() as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = self::projectFieldValue($key, $data[$key]);

            if (! self::isProjectFieldDefault($key, $value, $snapshot['fields'])) {
                $snapshot['fields'][$key] = $value;

                continue;
            }

            if (array_key_exists($key, $snapshot['fields'])) {
                $snapshot['fields'][$key] = self::projectConditionalClearedValue($key);
            }
        }

        $categoryId = is_numeric($data['category_id'] ?? null) ? (int) $data['category_id'] : null;
        $category = $categoryId !== null ? ProjectCategory::query()->find($categoryId) : null;

        $snapshot['category'] = $category === null ? null : [
            'id' => (int) $category->getKey(),
            'name' => $category->name,
            'slug' => $category->slug,
        ];

        $amenityIds = [];

        foreach ($amenitySelections as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $amenityIds[] = (int) $value;
            } elseif (is_array($value) && isset($value['id'])) {
                $amenityIds[] = (int) $value['id'];
            }
        }

        $amenityIds = array_values(array_unique(array_filter($amenityIds, static fn (int $id): bool => $id > 0)));
        sort($amenityIds);
        $snapshot['amenities'] = $amenityIds;

        $media = [];

        foreach (Project::mediaFields() as $field) {
            if ($field === Project::MEDIA_FIELD_DESCRIPTION) {
                continue;
            }

            $media[$field] = self::mediaIdList($mediaSelections[$field] ?? null);
        }

        $html = (string) ($data['detailed_description'] ?? '');
        $media[Project::MEDIA_FIELD_DESCRIPTION] = $html === ''
            ? []
            : app(ProjectMediaReferenceExtractor::class)->extract($html);

        $snapshot['media'] = $media;

        $snapshot['seo'] = [
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
        ];

        return $snapshot;
    }

    /**
     * Mirror the casts ContentSnapshotFactory::projectFields applies so
     * a form value and the stored value fingerprint identically.
     */
    private static function projectFieldValue(string $key, mixed $value): mixed
    {
        return match ($key) {
            'project_status' => $value instanceof ProjectStatus ? $value->value : $value,
            'type' => $value instanceof ProjectType ? $value->value : $value,
            'land_area_unit' => $value instanceof LandAreaUnit ? $value->value : $value,
            'is_featured' => (bool) $value,
            'is_for_sale', 'is_for_rent', 'requires_review' => (bool) $value,
            'display_order', 'building_count', 'floor_count', 'basement_count', 'total_units', 'parking_spaces' => $value === null || $value === '' ? null : (int) $value,
            'latitude', 'longitude', 'land_area_value' => $value === null || $value === '' ? null : $value,
            'unit_size_value', 'road_size_value', 'space_size_min_value', 'space_size_max_value', 'price_per_katha' => self::projectDecimalValue($value),
            'construction_started_at', 'expected_completion_at', 'actual_completion_at' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value === '' ? null : $value),
            'specifications' => ProjectSpecifications::normalize($value),
            'payment_plan' => ProjectPaymentPlan::normalize($value),
            'unit_types' => ProjectUnitTypes::normalize($value),
            'landmarks' => ProjectLandmarks::normalize($value),
            default => $value,
        };
    }

    /**
     * Project fields tracked only when set (see
     * ContentSnapshotFactory::projectFields). Order matters: a size
     * value comes before its unit, so the unit's default test reads
     * the already-updated value.
     *
     * @return list<string>
     */
    private static function projectConditionalFields(): array
    {
        return [
            'type',
            'tagline',
            'video_url',
            'beat_caption',
            'plot_no',
            'land_type',
            'facing',
            'deed_mutation_status',
            'google_maps_url',
            'internal_source_note',
            'unit_size_value',
            'unit_size_unit',
            'road_size_value',
            'road_size_unit',
            'space_size_min_value',
            'space_size_max_value',
            'space_size_unit',
            'price_per_katha',
            'is_for_sale',
            'is_for_rent',
            'requires_review',
            'highlights',
            'availability',
            'payment_plan',
            'unit_types',
            'landmarks',
        ];
    }

    /**
     * Whether a conditionally tracked project field holds its default
     * (unset) value, so it stays out of the snapshot. $fields is the
     * pending snapshot's fields as built so far: a size unit is
     * default exactly when its size value is.
     *
     * @param  array<string, mixed>  $fields
     */
    private static function isProjectFieldDefault(string $key, mixed $value, array $fields): bool
    {
        return match ($key) {
            'type' => $value === null || $value === '' || $value === ProjectType::Apartment->value,
            'tagline', 'video_url', 'beat_caption', 'plot_no', 'land_type', 'facing', 'deed_mutation_status', 'google_maps_url', 'internal_source_note' => ! filled($value),
            'unit_size_value', 'road_size_value', 'space_size_min_value', 'space_size_max_value', 'price_per_katha' => $value === null || $value === '',
            'unit_size_unit' => ($fields['unit_size_value'] ?? null) === null || ($fields['unit_size_value'] ?? null) === '',
            'road_size_unit' => ($fields['road_size_value'] ?? null) === null || ($fields['road_size_value'] ?? null) === '',
            'space_size_unit' => (($fields['space_size_min_value'] ?? null) === null || ($fields['space_size_min_value'] ?? null) === '')
                && (($fields['space_size_max_value'] ?? null) === null || ($fields['space_size_max_value'] ?? null) === ''),
            'is_for_sale', 'is_for_rent', 'requires_review' => $value !== true,
            'highlights', 'availability', 'payment_plan', 'unit_types', 'landmarks' => $value === null || $value === [] || $value === '',
            default => false,
        };
    }

    /**
     * The value a cleared conditional field carries in the pending
     * snapshot: its default, written explicitly so the edit form
     * shows it empty instead of the stale live value. The live
     * snapshot omits the key entirely, so a cleared field
     * fingerprints differently from the live record until it is
     * published — the approval then matches the pending revision,
     * as it does for any other pending edit.
     */
    private static function projectConditionalClearedValue(string $key): mixed
    {
        return match ($key) {
            'type' => ProjectType::Apartment->value,
            'is_for_sale', 'is_for_rent', 'requires_review' => false,
            default => null,
        };
    }

    /**
     * Format a decimal form value the way the model's decimal:2 cast
     * stores it, so the pending snapshot fingerprints identically to
     * the live record after publication.
     */
    private static function projectDecimalValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return list<int>
     */
    private static function mediaIdList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $candidates = is_array($value) ? array_values($value) : [$value];
        $ids = [];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && isset($candidate['media_id'])) {
                $candidate = $candidate['media_id'];
            }

            if (is_numeric($candidate) && (int) $candidate > 0) {
                $ids[] = (int) $candidate;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forPerson(Person $person, array $data): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($person);

        $snapshot['fields']['name'] = $data['name'] ?? $snapshot['fields']['name'];
        $snapshot['fields']['position_title'] = $data['position_title'] ?? null;
        $snapshot['fields']['bio'] = $data['bio'] ?? null;
        $snapshot['fields']['display_order'] = isset($data['display_order']) ? (int) $data['display_order'] : $snapshot['fields']['display_order'];

        if (filled($data['representing'] ?? null)) {
            $snapshot['fields']['representing'] = $data['representing'];
        } else {
            unset($snapshot['fields']['representing']);
        }

        if (filled($data['credentials'] ?? null)) {
            $snapshot['fields']['credentials'] = $data['credentials'];
        } else {
            unset($snapshot['fields']['credentials']);
        }

        if (filled($data['message'] ?? null)) {
            $snapshot['fields']['message'] = $data['message'];
        } else {
            unset($snapshot['fields']['message']);
        }

        if (! empty($data['appointed_on'])) {
            $snapshot['fields']['appointed_on'] = $data['appointed_on'] instanceof \DateTimeInterface
                ? $data['appointed_on']->format('Y-m-d')
                : $data['appointed_on'];
        } else {
            unset($snapshot['fields']['appointed_on']);
        }

        if (filled($data['other_appointments'] ?? null)) {
            $snapshot['fields']['other_appointments'] = $data['other_appointments'];
        } else {
            unset($snapshot['fields']['other_appointments']);
        }

        $memberships = ContentSnapshotFactory::membershipSnapshotRows($data['memberships'] ?? []);
        $primary = collect($memberships)->firstWhere('is_primary', true) ?? $memberships[0] ?? null;
        $primaryGroup = $primary !== null
            ? LeadershipGroup::query()->find($primary['leadership_group_id'])
            : null;

        $snapshot['fields']['leadership_type'] = $primaryGroup?->slug ?? 'board';

        if (count($memberships) > 1 || collect($memberships)->contains(static fn (array $row): bool => filled($row['designation']))) {
            $snapshot['memberships'] = $memberships;
        } else {
            unset($snapshot['memberships']);
        }

        $snapshot['media']['photo'] = ! empty($data['photo_media_id'])
            ? [(int) $data['photo_media_id']]
            : [];

        if (! empty($data['message_document_media_id'])) {
            $snapshot['media']['message_document'] = [(int) $data['message_document_media_id']];
        } else {
            unset($snapshot['media']['message_document']);
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forCommittee(Committee $committee, array $data): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($committee);

        foreach (['name', 'slug', 'charter', 'members_heading', 'chair_heading'] as $key) {
            if (array_key_exists($key, $data)) {
                $snapshot['fields'][$key] = $data[$key];
            }
        }

        $snapshot['fields']['committee_type_id'] = isset($data['committee_type_id']) && is_numeric($data['committee_type_id'])
            ? (int) $data['committee_type_id']
            : null;
        $snapshot['fields']['display_order'] = isset($data['display_order']) ? (int) $data['display_order'] : 0;
        $snapshot['fields']['chair_person_id'] = isset($data['chair_person_id']) && is_numeric($data['chair_person_id'])
            ? (int) $data['chair_person_id']
            : null;
        $snapshot['members'] = ContentSnapshotFactory::committeeMemberSnapshotRows($data['members'] ?? []);

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forInvestorDocument(InvestorDocument $document, array $data): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($document);

        foreach (['title', 'summary'] as $key) {
            if (array_key_exists($key, $data)) {
                $snapshot['fields'][$key] = $data[$key];
            }
        }

        $snapshot['fields']['type_id'] = isset($data['type_id']) && is_numeric($data['type_id']) ? (int) $data['type_id'] : null;
        $snapshot['fields']['fiscal_year_start'] = isset($data['fiscal_year_start']) && is_numeric($data['fiscal_year_start']) ? (int) $data['fiscal_year_start'] : null;
        $snapshot['fields']['period_type'] = $data['period_type'] ?? null;
        $snapshot['fields']['media_id'] = isset($data['media_id']) && is_numeric($data['media_id']) ? (int) $data['media_id'] : null;
        $snapshot['fields']['is_gated'] = (bool) ($data['is_gated'] ?? false);
        $snapshot['fields']['meeting_no'] = $data['meeting_no'] ?? null;
        $meetingDate = $data['meeting_date'] ?? null;
        $snapshot['fields']['meeting_date'] = $meetingDate instanceof \DateTimeInterface
            ? $meetingDate->format('Y-m-d')
            : ($meetingDate !== null && $meetingDate !== '' ? (string) $meetingDate : null);
        $snapshot['fields']['notice_media_id'] = isset($data['notice_media_id']) && is_numeric($data['notice_media_id']) ? (int) $data['notice_media_id'] : null;
        $snapshot['fields']['login_process_url'] = $data['login_process_url'] ?? null;

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forGovernanceContent(GovernanceContent $content, array $data): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($content);

        foreach (['statement', 'framework_text'] as $key) {
            if (array_key_exists($key, $data)) {
                $snapshot['fields'][$key] = $data[$key];
            }
        }

        if (array_key_exists('page', $data)) {
            $page = $data['page'];
            $snapshot['fields']['page'] = $page instanceof GovernanceContentPage ? $page->value : $page;
        }

        $snapshot['fields']['topics'] = GovernanceContent::normalizeTopics($data['topics'] ?? []);
        $snapshot['fields']['document_id'] = isset($data['document_id']) && is_numeric($data['document_id'])
            ? (int) $data['document_id']
            : null;

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function forPopupNotice(PopupNotice $notice, array $data): array
    {
        $snapshot = ContentSnapshotFactory::forRecord($notice);

        foreach (['title', 'body', 'link_label', 'link_url'] as $key) {
            if (array_key_exists($key, $data)) {
                $snapshot['fields'][$key] = $data[$key];
            }
        }

        if (array_key_exists('content_type', $data)) {
            $type = $data['content_type'];
            $snapshot['fields']['content_type'] = $type instanceof PopupNoticeContentType ? $type->value : $type;
        }

        if (array_key_exists('show_on', $data)) {
            $showOn = $data['show_on'];
            $snapshot['fields']['show_on'] = $showOn instanceof PopupNoticeShowOn ? $showOn->value : $showOn;
        }

        $snapshot['fields']['image_media_id'] = isset($data['image_media_id']) && is_numeric($data['image_media_id'])
            ? (int) $data['image_media_id']
            : null;
        $snapshot['fields']['pdf_media_id'] = isset($data['pdf_media_id']) && is_numeric($data['pdf_media_id'])
            ? (int) $data['pdf_media_id']
            : null;
        $snapshot['fields']['is_active'] = (bool) ($data['is_active'] ?? false);
        $snapshot['fields']['starts_at'] = self::pendingDateString($data['starts_at'] ?? null);
        $snapshot['fields']['ends_at'] = self::pendingDateString($data['ends_at'] ?? null);

        return $snapshot;
    }

    private static function pendingDateString(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (blank($value)) {
            return null;
        }

        return trim((string) $value);
    }
}
