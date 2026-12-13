<?php

namespace App\Support\Revisions;

use App\Enums\GovernanceContentPage;
use App\Enums\LandAreaUnit;
use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Committee;
use App\Models\CompanyProfile;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Support\Blocks\BlockRegistry;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Projects\ProjectLandmarks;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Projects\ProjectUnitTypes;

/**
 * Builds the full, reconstructable snapshot payload stored on every
 * revision. The same payload feeds the fingerprint, so anything that
 * belongs in the snapshot also participates in review approval matching.
 *
 * Deliberately excluded:
 *  - publication lifecycle (publication_status, published_at,
 *    PublicationEvents) — audited separately, restoring it would
 *    circumvent the publish authorization flow;
 *  - construction progress (work items, modes, manual percentage) —
 *    tracked by its own audit trail (ProjectProgressHistory) and must
 *    not invalidate editorial approvals;
 *  - record identity and audit metadata.
 */
final class ContentSnapshotFactory
{
    public const FORMAT = 1;

    public static function forRecord(Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice $record): array
    {
        return match (true) {
            $record instanceof Page => self::forPage($record),
            $record instanceof Project => self::forProject($record),
            $record instanceof CompanyProfile => self::forCompanyProfile($record),
            $record instanceof Committee => self::forCommittee($record),
            $record instanceof InvestorDocument => self::forInvestorDocument($record),
            $record instanceof GovernanceContent => self::forGovernanceContent($record),
            $record instanceof PopupNotice => self::forPopupNotice($record),
            default => self::forPerson($record),
        };
    }

    public static function forPage(Page $page): array
    {
        $blocks = $page->blocks()
            ->get()
            ->map(static fn (PageBlock $block): array => [
                'block_type' => (string) $block->block_type,
                'uuid' => (string) $block->uuid,
                'parent_uuid' => $block->parent_uuid,
                'sort_order' => (int) $block->sort_order,
                'schema_version' => (int) $block->schema_version,
                'config' => is_array($block->config) ? $block->config : [],
                'design' => is_array($block->design) ? $block->design : null,
                'label' => $block->label,
                'is_enabled' => (bool) $block->is_enabled,
            ])
            ->values()
            ->all();

        $htmlIds = self::htmlMediaIds((string) $page->content);
        $blockIds = self::blockMediaIds($blocks);

        $mediaIds = array_values(array_unique(array_merge($htmlIds, $blockIds)));
        sort($mediaIds);

        return [
            'revision_format' => self::FORMAT,
            'kind' => 'page',
            'content_type' => (string) $page->content_type,
            'title' => $page->title,
            'slug' => $page->slug,
            'excerpt' => $page->excerpt,
            'content' => $page->content,
            'content_version' => (int) $page->content_version,
            'template' => $page->template,
            'seo' => [
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'canonical_url' => $page->canonical_url,
            ],
            'blocks' => $page->content_type === Page::CONTENT_TYPE_BLOCKS ? $blocks : null,
            'media_ids' => $mediaIds,
        ];
    }

    public static function forProject(Project $project): array
    {
        $category = $project->category;

        $media = [
            Project::MEDIA_FIELD_COVER => $project->coverReference
                ? [(int) $project->coverReference->media_id]
                : [],
            Project::MEDIA_FIELD_GALLERY => $project->galleryReferences()
                ->pluck('media_id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
            Project::MEDIA_FIELD_FLOOR_PLANS => $project->floorPlanReferences()
                ->pluck('media_id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
            Project::MEDIA_FIELD_BROCHURES => $project->brochureReferences()
                ->pluck('media_id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
            Project::MEDIA_FIELD_DOCUMENTS => $project->documentReferences()
                ->pluck('media_id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
            Project::MEDIA_FIELD_DESCRIPTION => $project->descriptionReferences()
                ->pluck('media_id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
        ];

        $amenityIds = $project->amenities()->pluck('amenities.id')
            ->map(static fn (mixed $id): int => (int) $id)->all();
        sort($amenityIds);

        return [
            'revision_format' => self::FORMAT,
            'kind' => 'project',
            'fields' => self::projectFields($project),
            'category' => $category === null ? null : [
                'id' => (int) $category->getKey(),
                'name' => $category->name,
                'slug' => $category->slug,
            ],
            'amenities' => $amenityIds,
            'media' => $media,
            'seo' => [
                'seo_title' => $project->seo_title,
                'seo_description' => $project->seo_description,
                'canonical_url' => $project->canonical_url,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forPerson(Person $person): array
    {
        // leadership_type keeps its key and the PRIMARY team's slug, so
        // revisions taken before the multi-team migration stay valid and
        // nothing flips to "Approval outdated" for an unchanged record.
        // representing and credentials are tracked like position_title —
        // but only when set: a key that appears for every record would
        // change the live fingerprint of all previously approved people
        // (their old snapshots have no such key) and falsely flag every
        // approval as outdated.
        $fields = [
            'name' => $person->name,
            'position_title' => $person->position_title,
            'leadership_type' => $person->primaryGroup()?->slug ?? 'board',
            'bio' => $person->bio,
            'display_order' => (int) $person->display_order,
        ];

        if (filled($person->representing)) {
            $fields['representing'] = $person->representing;
        }

        if (filled($person->credentials)) {
            $fields['credentials'] = $person->credentials;
        }

        // The message, appointment date and other appointments are shown
        // on the public detail page, so they are review-tracked content
        // too — but only when set, so previously approved people without
        // them keep their fingerprint (same conditional-key rule as
        // representing/credentials above). The message PDF is tracked
        // under media for the same reason.
        if (filled($person->message)) {
            $fields['message'] = $person->message;
        }

        if ($person->appointed_on !== null) {
            $fields['appointed_on'] = $person->appointed_on->toDateString();
        }

        if (filled($person->other_appointments)) {
            $fields['other_appointments'] = $person->other_appointments;
        }

        $media = [
            'photo' => $person->photo_media_id !== null ? [(int) $person->photo_media_id] : [],
        ];

        if ($person->message_document_media_id !== null) {
            $media['message_document'] = [(int) $person->message_document_media_id];
        }

        // Memberships beyond the primary-only default are tracked too:
        // a second team, or a designation on the single team, changes
        // where the person appears publicly. The key appears only then,
        // so previously approved single-team people keep their fingerprint
        // (same conditional-key rule as representing/credentials above).
        $memberships = self::membershipSnapshotRows(
            $person->groups->map(static fn ($group): array => [
                'leadership_group_id' => (int) $group->getKey(),
                'designation' => $group->pivot->designation ?? null,
                'display_order' => (int) ($group->pivot->display_order ?? 0),
                'is_primary' => (bool) ($group->pivot->is_primary ?? false),
            ])->all(),
        );

        $snapshot = [
            'revision_format' => self::FORMAT,
            'kind' => 'person',
            'fields' => $fields,
            'media' => $media,
        ];

        if (count($memberships) > 1 || collect($memberships)->contains(static fn (array $row): bool => filled($row['designation']))) {
            $snapshot['memberships'] = $memberships;
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public static function forCommittee(Committee $committee): array
    {
        return [
            'revision_format' => self::FORMAT,
            'kind' => 'committee',
            'fields' => [
                'name' => $committee->name,
                'slug' => $committee->slug,
                'committee_type_id' => $committee->committee_type_id !== null ? (int) $committee->committee_type_id : null,
                'charter' => $committee->charter,
                'members_heading' => $committee->members_heading,
                'chair_heading' => $committee->chair_heading,
                'display_order' => (int) $committee->display_order,
                'chair_person_id' => $committee->chair_person_id !== null ? (int) $committee->chair_person_id : null,
            ],
            'members' => self::committeeMemberSnapshotRows(
                $committee->members->map(static fn ($member): array => [
                    'person_id' => (int) $member->getKey(),
                    'role' => $member->pivot->role ?? null,
                    'display_order' => (int) ($member->pivot->display_order ?? 0),
                ])->all(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forInvestorDocument(InvestorDocument $document): array
    {
        return [
            'revision_format' => self::FORMAT,
            'kind' => 'investor_document',
            'fields' => [
                'title' => $document->title,
                'type_id' => $document->type_id !== null ? (int) $document->type_id : null,
                'fiscal_year_start' => $document->fiscal_year_start !== null ? (int) $document->fiscal_year_start : null,
                'period_type' => $document->period_type,
                'summary' => $document->summary,
                'media_id' => $document->media_id !== null ? (int) $document->media_id : null,
                'is_gated' => (bool) $document->is_gated,
                'meeting_no' => $document->meeting_no,
                'meeting_date' => $document->meeting_date?->format('Y-m-d'),
                'notice_media_id' => $document->notice_media_id !== null ? (int) $document->notice_media_id : null,
                'login_process_url' => $document->login_process_url,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forGovernanceContent(GovernanceContent $content): array
    {
        return [
            'revision_format' => self::FORMAT,
            'kind' => 'governance_content',
            'fields' => [
                'page' => $content->page instanceof GovernanceContentPage
                    ? $content->page->value
                    : $content->page,
                'statement' => $content->statement,
                'topics' => GovernanceContent::normalizeTopics($content->topics),
                'framework_text' => $content->framework_text,
                'document_id' => $content->document_id !== null ? (int) $content->document_id : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forPopupNotice(PopupNotice $notice): array
    {
        return [
            'revision_format' => self::FORMAT,
            'kind' => 'popup_notice',
            'fields' => [
                'title' => $notice->title,
                'content_type' => $notice->content_type instanceof PopupNoticeContentType
                    ? $notice->content_type->value
                    : $notice->content_type,
                'body' => $notice->body,
                'image_media_id' => $notice->image_media_id !== null ? (int) $notice->image_media_id : null,
                'pdf_media_id' => $notice->pdf_media_id !== null ? (int) $notice->pdf_media_id : null,
                'link_label' => $notice->link_label,
                'link_url' => $notice->link_url,
                'show_on' => $notice->show_on instanceof PopupNoticeShowOn
                    ? $notice->show_on->value
                    : $notice->show_on,
                'starts_at' => $notice->starts_at?->format('Y-m-d'),
                'ends_at' => $notice->ends_at?->format('Y-m-d'),
                'is_active' => (bool) $notice->is_active,
            ],
        ];
    }

    /**
     * Normalise membership rows into the canonical snapshot shape shared
     * by the live snapshot and pending snapshots built from form data:
     * one row per group (first wins), exactly the stored pivot values,
     * sorted by display order then group id so the fingerprint is stable
     * regardless of repeater order.
     *
     * @param  array<int, array{leadership_group_id: mixed, designation?: mixed, display_order?: mixed, is_primary?: mixed}>  $rows
     * @return list<array{leadership_group_id: int, designation: string|null, display_order: int, is_primary: bool}>
     */
    public static function membershipSnapshotRows(array $rows): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $groupId = is_numeric($row['leadership_group_id'] ?? null) ? (int) $row['leadership_group_id'] : null;

            if ($groupId === null || isset($normalized[$groupId])) {
                continue;
            }

            $normalized[$groupId] = [
                'leadership_group_id' => $groupId,
                'designation' => filled($row['designation'] ?? null) ? mb_substr(trim((string) $row['designation']), 0, 150) : null,
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
                'is_primary' => (bool) ($row['is_primary'] ?? false),
            ];
        }

        $list = array_values($normalized);

        usort($list, static fn (array $a, array $b): int => $a['display_order'] <=> $b['display_order'] ?: $a['leadership_group_id'] <=> $b['leadership_group_id']);

        return $list;
    }

    /**
     * Normalise committee member rows into the canonical snapshot shape.
     * A blank role stores as 'Member' (see Committee::syncMembers), so
     * the snapshot applies the same rule — otherwise a pending snapshot
     * built from the form would never match the live snapshot after
     * publishing, even when nothing actually changed.
     *
     * @param  array<int, array{person_id: mixed, role?: mixed, display_order?: mixed}>  $rows
     * @return list<array{person_id: int, role: string, display_order: int}>
     */
    public static function committeeMemberSnapshotRows(array $rows): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $personId = is_numeric($row['person_id'] ?? null) ? (int) $row['person_id'] : null;

            if ($personId === null || isset($normalized[$personId])) {
                continue;
            }

            $normalized[$personId] = [
                'person_id' => $personId,
                'role' => filled($row['role'] ?? null) ? mb_substr(trim((string) $row['role']), 0, 32) : 'Member',
                'display_order' => max(0, (int) ($row['display_order'] ?? 0)),
            ];
        }

        $list = array_values($normalized);

        usort($list, static fn (array $a, array $b): int => $a['display_order'] <=> $b['display_order'] ?: $a['person_id'] <=> $b['person_id']);

        return $list;
    }

    /**
     * The structured `/company` profile is a singleton record, so its
     * snapshot carries every editorial field plus its public social image.
     * Publication lifecycle and audit metadata stay out: they are recorded
     * separately and must never be restored through a revision.
     *
     * @return array<string, mixed>
     */
    public static function forCompanyProfile(CompanyProfile $profile): array
    {
        return [
            'revision_format' => self::FORMAT,
            'kind' => 'company_profile',
            'fields' => [
                'eyebrow' => $profile->eyebrow,
                'heading' => $profile->heading,
                'intro' => $profile->intro,
                'about' => $profile->about,
                'history_intro' => $profile->history_intro,
                'milestones' => self::companyProfileMilestones($profile->milestones),
                'mission' => $profile->mission,
                'vision' => $profile->vision,
                'values' => self::companyProfileValues($profile->values),
                'founded_on' => $profile->founded_on?->toDateString(),
                'commercial_operations_year' => $profile->commercial_operations_year,
                'public_company_since' => $profile->public_company_since?->toDateString(),
                'head_office' => $profile->head_office,
                'registered_address' => $profile->registered_address,
            ],
            'seo' => [
                'meta_title' => $profile->meta_title,
                'meta_description' => $profile->meta_description,
                'canonical_url' => $profile->canonical_url,
            ],
            'media' => [
                'og_image' => $profile->og_image_media_id !== null
                    ? [(int) $profile->og_image_media_id]
                    : [],
            ],
        ];
    }

    /**
     * Keep the editor-supplied order (milestones are chronological by
     * design) but project each row onto a fixed key set so stray state can
     * never destabilize the fingerprint.
     *
     * @return list<array{year: string, title: string, description: string|null}>
     */
    private static function companyProfileMilestones(mixed $milestones): array
    {
        if (! is_array($milestones)) {
            return [];
        }

        $normalized = [];

        foreach (array_values($milestones) as $milestone) {
            if (! is_array($milestone)) {
                continue;
            }

            $description = trim((string) ($milestone['description'] ?? ''));

            $normalized[] = [
                'year' => trim((string) ($milestone['year'] ?? '')),
                'title' => trim((string) ($milestone['title'] ?? '')),
                'description' => $description === '' ? null : $description,
            ];
        }

        return $normalized;
    }

    /**
     * @return list<array{title: string, description: string|null}>
     */
    private static function companyProfileValues(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $normalized = [];

        foreach (array_values($values) as $value) {
            if (! is_array($value)) {
                continue;
            }

            $description = trim((string) ($value['description'] ?? ''));

            $normalized[] = [
                'title' => trim((string) ($value['title'] ?? '')),
                'description' => $description === '' ? null : $description,
            ];
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private static function projectFields(Project $project): array
    {
        $fields = [
            'name' => $project->name,
            'slug' => $project->slug,
            'code' => $project->code,
            'short_description' => $project->short_description,
            'detailed_description' => $project->detailed_description,
            'project_status' => $project->project_status instanceof ProjectStatus
                ? $project->project_status->value
                : $project->project_status,
            'is_featured' => (bool) $project->is_featured,
            'display_order' => (int) $project->display_order,
            'address' => $project->address,
            'area' => $project->area,
            'city' => $project->city,
            'postal_code' => $project->postal_code,
            'latitude' => $project->latitude,
            'longitude' => $project->longitude,
            'land_area_value' => $project->land_area_value,
            'land_area_unit' => $project->land_area_unit instanceof LandAreaUnit
                ? $project->land_area_unit->value
                : $project->land_area_unit,
            'building_count' => $project->building_count,
            'floor_count' => $project->floor_count,
            'floor_label' => $project->floor_label,
            'basement_count' => $project->basement_count,
            'total_units' => $project->total_units,
            'parking_info' => $project->parking_info,
            'parking_spaces' => $project->parking_spaces,
            'construction_started_at' => $project->construction_started_at?->toDateString(),
            'expected_completion_at' => $project->expected_completion_at?->toDateString(),
            'actual_completion_at' => $project->actual_completion_at?->toDateString(),
            'architect' => $project->architect,
            'rajuk_approval_ref' => $project->rajuk_approval_ref,
            'specifications' => ProjectSpecifications::normalize($project->specifications),
        ];

        // Content the form edits that the snapshot never tracked: the
        // repeaters (highlights, availability, payment plan, unit
        // types, landmarks) and the fields the project-form rebuild
        // added (type, tagline, sizes, land details, sale/rent
        // toggles, video, feature-photo caption) plus the Maps link,
        // the internal source note and the review toggle. Without
        // them, an edit to a live project silently discards those
        // fields: the pending snapshot cannot see them, so its
        // fingerprint matches the live one and no pending revision is
        // recorded.
        //
        // A key appears only when set, so previously approved records
        // without the content keep their fingerprint (same
        // conditional-key rule as Person).
        $type = $project->type;

        if ($type instanceof ProjectType && $type !== ProjectType::Apartment) {
            $fields['type'] = $type->value;
        }

        foreach (['tagline', 'video_url', 'beat_caption', 'plot_no', 'land_type', 'facing', 'deed_mutation_status', 'google_maps_url', 'internal_source_note'] as $key) {
            if (filled($project->{$key})) {
                $fields[$key] = $project->{$key};
            }
        }

        foreach (['unit_size_value', 'road_size_value', 'price_per_katha', 'space_size_min_value', 'space_size_max_value'] as $key) {
            if ($project->{$key} !== null) {
                $fields[$key] = $project->{$key};
            }
        }

        if ($project->unit_size_value !== null && filled($project->unit_size_unit)) {
            $fields['unit_size_unit'] = $project->unit_size_unit;
        }

        if ($project->road_size_value !== null && filled($project->road_size_unit)) {
            $fields['road_size_unit'] = $project->road_size_unit;
        }

        if (($project->space_size_min_value !== null || $project->space_size_max_value !== null) && filled($project->space_size_unit)) {
            $fields['space_size_unit'] = $project->space_size_unit;
        }

        if ($project->is_for_sale) {
            $fields['is_for_sale'] = true;
        }

        if ($project->is_for_rent) {
            $fields['is_for_rent'] = true;
        }

        // The review toggle travels through the pending snapshot like
        // the sale/rent toggles: switching it on publishes directly
        // (the live record is ungated), while switching it off needs
        // an approval first, because the live gate still applies
        // until the change itself is published.
        if ($project->requires_review) {
            $fields['requires_review'] = true;
        }

        if (filled($project->highlights)) {
            $fields['highlights'] = $project->highlights;
        }

        if (filled($project->availability)) {
            $fields['availability'] = $project->availability;
        }

        $paymentPlan = ProjectPaymentPlan::normalize($project->payment_plan);

        if ($paymentPlan !== null) {
            $fields['payment_plan'] = $paymentPlan;
        }

        $unitTypes = ProjectUnitTypes::normalize($project->unit_types);

        if ($unitTypes !== null) {
            $fields['unit_types'] = $unitTypes;
        }

        $landmarks = ProjectLandmarks::normalize($project->landmarks);

        if ($landmarks !== null) {
            $fields['landmarks'] = $landmarks;
        }

        return $fields;
    }

    /**
     * Public so pending snapshots built from form data can recompute the
     * media reference set with exactly the same rules as a live snapshot.
     *
     * @return array<int, int>
     */
    public static function htmlMediaIds(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        return app(PageMediaReferenceExtractor::class)->extract($html);
    }

    /**
     * Public so pending snapshots built from form data can recompute the
     * media reference set with exactly the same rules as a live snapshot.
     *
     * @param  list<array{block_type: string, config: array<string, mixed>}>  $blocks
     * @return array<int, int>
     */
    public static function blockMediaIds(array $blocks): array
    {
        $registry = app(BlockRegistry::class);
        $ids = [];

        foreach ($blocks as $block) {
            $definition = $registry->get((string) $block['block_type']);

            if ($definition === null) {
                continue;
            }

            try {
                $ids = [...$ids, ...$definition->mediaIds((array) $block['config'])];
            } catch (\Throwable) {
                // A malformed stored config is rejected on save and skipped
                // on render; it contributes nothing to the reference set.
                continue;
            }
        }

        $unique = array_unique(array_map('intval', $ids));
        sort($unique);

        return $unique;
    }
}
