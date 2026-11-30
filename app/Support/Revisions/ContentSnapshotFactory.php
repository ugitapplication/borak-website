<?php

namespace App\Support\Revisions;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Models\CompanyProfile;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Models\Project;
use App\Support\Blocks\BlockRegistry;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Projects\ProjectSpecifications;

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

    public static function forRecord(Page|Project|Person|CompanyProfile $record): array
    {
        return match (true) {
            $record instanceof Page => self::forPage($record),
            $record instanceof Project => self::forProject($record),
            $record instanceof CompanyProfile => self::forCompanyProfile($record),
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

        return [
            'revision_format' => self::FORMAT,
            'kind' => 'person',
            'fields' => $fields,
            'media' => [
                'photo' => $person->photo_media_id !== null ? [(int) $person->photo_media_id] : [],
            ],
        ];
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
        return [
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
    }

    /**
     * @return array<int, int>
     */
    private static function htmlMediaIds(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        return app(PageMediaReferenceExtractor::class)->extract($html);
    }

    /**
     * @param  list<array{block_type: string, config: array<string, mixed>}>  $blocks
     * @return array<int, int>
     */
    private static function blockMediaIds(array $blocks): array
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
