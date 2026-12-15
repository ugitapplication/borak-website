<?php

namespace App\Support\Revisions;

use App\Enums\GovernanceContentPage;
use App\Enums\PageStatus;
use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Models\Amenity;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewIntegrity;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Restores a historical revision into the live record. The snapshot is
 * authoritative for all content it captured (including media references
 * and structured relations). Publication lifecycle and project
 * construction progress are never restored. A successful restore always
 * appends a new revision so history is never rewritten.
 */
final class ContentRevisionRestorer
{
    public function __construct(
        private readonly ContentRevisionRecorder $recorder,
        private readonly MediaReferenceSynchronizer $media,
    ) {}

    /**
     * @param  bool  $assertPublishable  False when the caller already gated publication itself (Publish changes).
     * @param  string|null  $summary  Summary recorded on the restore revision; defaults to the standard restore text.
     */
    public function restore(ContentRevision $revision, User $actor, bool $assertPublishable = true, ?string $summary = null): Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice
    {
        return DB::transaction(function () use ($revision, $actor, $assertPublishable, $summary): Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice {
            /** @var Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice|null $record */
            $record = $this->loadRevisionable($revision);

            if (! $record instanceof Page
                && ! $record instanceof Project
                && ! $record instanceof Person
                && ! $record instanceof CompanyProfile
                && ! $record instanceof Committee
                && ! $record instanceof InvestorDocument
                && ! $record instanceof GovernanceContent
                && ! $record instanceof PopupNotice) {
                throw new RuntimeException('The content for this revision could not be found.');
            }

            if (method_exists($record, 'trashed') && $record->trashed()) {
                throw new RuntimeException('Restore the record from the trash before restoring a historical revision.');
            }

            $snapshot = $revision->snapshot;

            if (! is_array($snapshot)) {
                throw new RuntimeException('This revision snapshot is invalid.');
            }

            $liveFingerprintBefore = ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));

            if (($snapshot['kind'] ?? null) === 'page' && $record instanceof Page) {
                $this->restorePage($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'project' && $record instanceof Project) {
                $this->restoreProject($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'person' && $record instanceof Person) {
                $this->restorePerson($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'company_profile' && $record instanceof CompanyProfile) {
                $this->restoreCompanyProfile($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'committee' && $record instanceof Committee) {
                $this->restoreCommittee($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'investor_document' && $record instanceof InvestorDocument) {
                $this->restoreInvestorDocument($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'governance_content' && $record instanceof GovernanceContent) {
                $this->restoreGovernanceContent($record, $snapshot, $actor);
            } elseif (($snapshot['kind'] ?? null) === 'popup_notice' && $record instanceof PopupNotice) {
                $this->restorePopupNotice($record, $snapshot, $actor);
            } else {
                throw new RuntimeException('This revision does not belong to a compatible record.');
            }

            $record->refresh();

            $this->recorder->record(
                $record,
                $actor,
                $summary ?? 'Restored from revision #'.$revision->revision_number.'.',
                ContentRevision::ORIGIN_RESTORE,
            );

            if (! $assertPublishable) {
                return $record;
            }

            // A restore of an already-published/scheduled record must not
            // leave unapproved live content. Roll everything back if the
            // restored content is not currently approved. The check reads
            // the LIVE row: pending edits are not what was just restored.
            if ($record instanceof Page) {
                $exposed = $record->status === PageStatus::Published
                    || $record->status === PageStatus::Scheduled
                    || $record->status === PageStatus::Changed;
                $key = $record->content_type === Page::CONTENT_TYPE_BLOCKS
                    ? Block::VALIDATION_KEY
                    : 'data.content';
            } elseif ($record instanceof Person) {
                $exposed = $record->isPublished() || $record->isScheduled();
                $key = 'data.name';
            } elseif ($record instanceof CompanyProfile) {
                $exposed = $record->isPublished() || $record->isScheduled();
                $key = 'data.publication_status';
            } elseif ($record instanceof Committee || $record instanceof InvestorDocument || $record instanceof GovernanceContent || $record instanceof PopupNotice) {
                $exposed = $record->isPublished() || $record->isScheduled();
                $key = 'data.publication_status';
            } else {
                $exposed = $record->publication_status === PublicationStatus::Published
                    || $record->publication_status === PublicationStatus::Scheduled
                    || $record->publication_status === PublicationStatus::Changed;
                $key = 'data.content';
            }

            if ($exposed) {
                if ($record instanceof Committee || $record instanceof InvestorDocument || $record instanceof GovernanceContent || $record instanceof PopupNotice) {
                    $this->assertFlagTypeRestorable($record, $actor, $liveFingerprintBefore, $key);
                } else {
                    app(ReviewIntegrity::class)->assertLivePublishable($record, $key);
                }
            }

            return $record;
        });
    }

    private function loadRevisionable(ContentRevision $revision): Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice|null
    {
        $query = $revision->revisionable();

        if (in_array(SoftDeletes::class, class_uses_recursive($revision->revisionable_type), true)) {
            $query->withTrashed();
        }

        /** @var Page|Project|Person|CompanyProfile|null $record */
        $record = $query->lockForUpdate()->first();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreCompanyProfile(CompanyProfile $profile, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $ogImageId = data_get($snapshot, 'media.og_image.0');
        $ogImageId = is_numeric($ogImageId) ? (int) $ogImageId : null;

        if ($ogImageId !== null && ! Media::query()
            ->whereKey($ogImageId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists()) {
            $ogImageId = null;
        }

        $profile->forceFill([
            'eyebrow' => $fields['eyebrow'] ?? null,
            'heading' => $fields['heading'] ?? $profile->heading,
            'intro' => $fields['intro'] ?? $profile->intro,
            'about' => $fields['about'] ?? null,
            'history_intro' => $fields['history_intro'] ?? null,
            'milestones' => is_array($fields['milestones'] ?? null) ? array_values($fields['milestones']) : [],
            'mission' => $fields['mission'] ?? null,
            'vision' => $fields['vision'] ?? null,
            'values' => is_array($fields['values'] ?? null) ? array_values($fields['values']) : [],
            'founded_on' => $fields['founded_on'] ?? null,
            'commercial_operations_year' => $fields['commercial_operations_year'] ?? null,
            'public_company_since' => $fields['public_company_since'] ?? null,
            'head_office' => $fields['head_office'] ?? null,
            'registered_address' => $fields['registered_address'] ?? null,
            'meta_title' => data_get($snapshot, 'seo.meta_title'),
            'meta_description' => data_get($snapshot, 'seo.meta_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'og_image_media_id' => $ogImageId,
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePage(Page $page, array $snapshot, User $actor): void
    {
        $contentType = ($snapshot['content_type'] ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS
            ? Page::CONTENT_TYPE_BLOCKS
            : Page::CONTENT_TYPE_HTML;

        // A historical snapshot must never reclaim a path that now belongs
        // to the application (or to a module introduced after the snapshot).
        // The homepage keeps its fixed address for the same reason.
        $restoredSlug = $page->isHomepage()
            ? $page->slug
            : (string) ($snapshot['slug'] ?? $page->slug);

        if (! $page->isHomepage() && Page::isReservedSlug($restoredSlug)) {
            $restoredSlug = $page->slug;
        }

        $page->forceFill([
            'title' => $snapshot['title'] ?? $page->title,
            // The homepage address is an identity, not content: a historical
            // snapshot must never move the live homepage away from its slug.
            'slug' => $restoredSlug,
            'excerpt' => $snapshot['excerpt'] ?? null,
            'content' => $snapshot['content'] ?? null,
            'content_type' => $contentType,
            'content_version' => (int) ($snapshot['content_version'] ?? 1),
            'template' => $snapshot['template'] ?? null,
            'meta_title' => data_get($snapshot, 'seo.meta_title'),
            'meta_description' => data_get($snapshot, 'seo.meta_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'updated_by' => $actor->getKey(),
        ])->save();

        $blockRows = $contentType === Page::CONTENT_TYPE_BLOCKS
            ? $this->normalizePageBlocks($snapshot['blocks'] ?? [])
            : [];

        $this->syncPageBlocks($page, $blockRows, $actor);
        $this->syncPageMedia($page, $blockRows);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreProject(Project $project, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $categoryId = data_get($snapshot, 'category.id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        if ($categoryId !== null && ! ProjectCategory::query()->whereKey($categoryId)->exists()) {
            $categoryId = null;
        }

        $project->forceFill(array_merge($fields, [
            'category_id' => $categoryId,
            'seo_title' => data_get($snapshot, 'seo.seo_title'),
            'seo_description' => data_get($snapshot, 'seo.seo_description'),
            'canonical_url' => data_get($snapshot, 'seo.canonical_url'),
            'updated_by' => $actor->getKey(),
        ]))->save();

        $amenityIds = collect($snapshot['amenities'] ?? [])
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $existingAmenityIds = $amenityIds === []
            ? []
            : Amenity::query()->whereIn('id', $amenityIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $project->amenities()->sync($existingAmenityIds);

        $media = is_array($snapshot['media'] ?? null) ? $snapshot['media'] : [];

        foreach (Project::mediaFields() as $field) {
            $ids = collect($media[$field] ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            // Restore the exact snapshotted reference set (including
            // description embeds) so the revision reconstructs faithfully.
            $this->media->sync($project, $field, $ids);
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePerson(Person $person, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $photoId = data_get($snapshot, 'media.photo.0');
        $photoId = is_numeric($photoId) ? (int) $photoId : null;

        if ($photoId !== null && ! Media::query()
            ->whereKey($photoId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists()) {
            $photoId = null;
        }

        $messageDocumentId = data_get($snapshot, 'media.message_document.0');
        $messageDocumentId = is_numeric($messageDocumentId) ? (int) $messageDocumentId : null;

        if ($messageDocumentId !== null && ! Media::query()
            ->whereKey($messageDocumentId)
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->where('extension', 'pdf')
            ->exists()) {
            $messageDocumentId = null;
        }

        $groupSlug = $fields['leadership_type'] ?? null;
        $groupId = is_string($groupSlug)
            ? LeadershipGroup::query()->where('slug', $groupSlug)->value('id')
            : null;

        $person->forceFill([
            'name' => $fields['name'] ?? $person->name,
            'position_title' => $fields['position_title'] ?? $person->position_title,
            // representing, credentials, message and other appointments are
            // tracked only when set (see ContentSnapshotFactory::forPerson):
            // an absent key means the value was empty at snapshot time, so
            // restore it to null.
            'representing' => array_key_exists('representing', $fields) ? $fields['representing'] : null,
            'credentials' => array_key_exists('credentials', $fields) ? $fields['credentials'] : null,
            'bio' => $fields['bio'] ?? null,
            'message' => array_key_exists('message', $fields) ? $fields['message'] : null,
            'appointed_on' => $fields['appointed_on'] ?? null,
            'other_appointments' => array_key_exists('other_appointments', $fields) ? $fields['other_appointments'] : null,
            'display_order' => (int) ($fields['display_order'] ?? $person->display_order),
            'photo_media_id' => $photoId,
            'message_document_media_id' => $messageDocumentId,
            'updated_by' => $actor->getKey(),
        ])->save();

        // When the snapshot carries the full memberships key, sync it
        // exactly (teams, designations, order, primary). Older revisions
        // carry only the PRIMARY team (under leadership_type): restoring
        // makes that team the primary membership and clears the flag on
        // the others; an unresolvable slug leaves the current memberships
        // untouched. An existing membership keeps its designation — the
        // old snapshot never stored one, so restoring must not erase it.
        if (isset($snapshot['memberships']) && is_array($snapshot['memberships'])) {
            $person->syncMemberships($snapshot['memberships']);

            return;
        }

        if ($groupId !== null) {
            if (! $person->groups()->where('leadership_groups.id', $groupId)->exists()) {
                $person->groups()->attach($groupId, [
                    'designation' => null,
                    'display_order' => (int) $person->display_order,
                    'is_primary' => true,
                ]);
            }

            $person->groups()->newPivotQuery()
                ->where('person_id', $person->getKey())
                ->update(['is_primary' => false]);
            $person->groups()->newPivotQuery()
                ->where('person_id', $person->getKey())
                ->where('leadership_group_id', $groupId)
                ->update(['is_primary' => true]);
            $person->unsetRelation('groups');
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreCommittee(Committee $committee, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $typeId = $fields['committee_type_id'] ?? null;
        $typeId = is_numeric($typeId) ? (int) $typeId : null;

        if ($typeId !== null && ! CommitteeType::query()->whereKey($typeId)->exists()) {
            $typeId = null;
        }

        $chairId = $fields['chair_person_id'] ?? null;
        $chairId = is_numeric($chairId) ? (int) $chairId : null;

        if ($chairId !== null && ! Person::query()->whereKey($chairId)->exists()) {
            $chairId = null;
        }

        $committee->forceFill([
            'name' => $fields['name'] ?? $committee->name,
            'slug' => $fields['slug'] ?? $committee->slug,
            'committee_type_id' => $typeId,
            'charter' => $fields['charter'] ?? null,
            'members_heading' => $fields['members_heading'] ?? null,
            'chair_heading' => $fields['chair_heading'] ?? null,
            'display_order' => (int) ($fields['display_order'] ?? $committee->display_order),
            'chair_person_id' => $chairId,
            'updated_by' => $actor->getKey(),
        ])->save();

        if (is_array($snapshot['members'] ?? null)) {
            $committee->syncMembers($snapshot['members']);
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreInvestorDocument(InvestorDocument $document, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $mediaId = $fields['media_id'] ?? null;
        $mediaId = is_numeric($mediaId) ? (int) $mediaId : null;

        if ($mediaId !== null && ! Media::query()->whereKey($mediaId)->exists()) {
            $mediaId = null;
        }

        $noticeMediaId = $fields['notice_media_id'] ?? null;
        $noticeMediaId = is_numeric($noticeMediaId) ? (int) $noticeMediaId : null;

        if ($noticeMediaId !== null && ! Media::query()->whereKey($noticeMediaId)->exists()) {
            $noticeMediaId = null;
        }

        $meetingDate = $fields['meeting_date'] ?? null;
        $meetingDate = filled($meetingDate) ? (string) $meetingDate : null;

        $typeId = $fields['type_id'] ?? null;
        $typeId = is_numeric($typeId) ? (int) $typeId : null;

        if ($typeId !== null && ! InvestorDocumentType::query()->whereKey($typeId)->exists()) {
            $typeId = null;
        }

        // Old snapshots stored the type as the enum slug: the type
        // slugs are identical to the old enum values, so the lookup is
        // exact.
        if ($typeId === null && is_string($fields['category'] ?? null)) {
            $resolved = InvestorDocumentType::query()->where('slug', $fields['category'])->value('id');
            $typeId = $resolved !== null ? (int) $resolved : null;
        }

        // Old snapshots stored a single calendar year, which cannot be
        // mapped to a fiscal-year range mechanically (a 2026 Q1 is FY
        // 2026–27; a 2025 annual report is FY 2024–25), so it is
        // deliberately NOT carried over: a restored old revision lands
        // Undated and Finance sets the fiscal year in the form.
        $fiscalYearStart = $fields['fiscal_year_start'] ?? null;
        $fiscalYearStart = isset($fiscalYearStart) && is_numeric($fiscalYearStart) ? (int) $fiscalYearStart : null;

        // Old snapshots stored the period as free text; the known
        // values map exactly onto the structured period types.
        $periodType = $fields['period_type'] ?? null;

        if ($periodType === null && is_string($fields['period_label'] ?? null)) {
            $periodType = match (strtolower(trim($fields['period_label']))) {
                'q1' => 'q1',
                'q2' => 'q2',
                'q3' => 'q3',
                'q4' => 'q4',
                'half-year', 'half year', 'half_year' => 'half_year',
                'annual' => 'annual',
                default => null,
            };
        }

        $document->forceFill([
            'title' => $fields['title'] ?? $document->title,
            'type_id' => $typeId,
            'fiscal_year_start' => $fiscalYearStart,
            'period_type' => $periodType,
            'summary' => $fields['summary'] ?? null,
            'media_id' => $mediaId,
            'is_gated' => (bool) ($fields['is_gated'] ?? false),
            'meeting_no' => $fields['meeting_no'] ?? null,
            'meeting_date' => $meetingDate,
            'notice_media_id' => $noticeMediaId,
            'login_process_url' => $fields['login_process_url'] ?? null,
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restoreGovernanceContent(GovernanceContent $content, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $documentId = $fields['document_id'] ?? null;
        $documentId = is_numeric($documentId) ? (int) $documentId : null;

        if ($documentId !== null && ! InvestorDocument::query()->whereKey($documentId)->exists()) {
            $documentId = null;
        }

        $page = $fields['page'] ?? null;

        if (is_string($page)) {
            $page = GovernanceContentPage::tryFrom($page) ?? $content->page;
        }

        $content->forceFill([
            'page' => $page,
            'statement' => $fields['statement'] ?? null,
            'topics' => GovernanceContent::normalizeTopics($fields['topics'] ?? []),
            'framework_text' => $fields['framework_text'] ?? null,
            'document_id' => $documentId,
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function restorePopupNotice(PopupNotice $notice, array $snapshot, User $actor): void
    {
        $fields = is_array($snapshot['fields'] ?? null) ? $snapshot['fields'] : [];

        $imageId = $fields['image_media_id'] ?? null;
        $imageId = is_numeric($imageId) ? (int) $imageId : null;

        if ($imageId !== null && ! Media::query()->whereKey($imageId)->exists()) {
            $imageId = null;
        }

        $pdfId = $fields['pdf_media_id'] ?? null;
        $pdfId = is_numeric($pdfId) ? (int) $pdfId : null;

        if ($pdfId !== null && ! Media::query()->whereKey($pdfId)->exists()) {
            $pdfId = null;
        }

        $type = $fields['content_type'] ?? null;

        if (is_string($type)) {
            $type = PopupNoticeContentType::tryFrom($type) ?? $notice->content_type;
        }

        $showOn = $fields['show_on'] ?? null;

        if (is_string($showOn)) {
            $showOn = PopupNoticeShowOn::tryFrom($showOn) ?? $notice->show_on;
        }

        $notice->forceFill([
            // A removed title or label is a null in the snapshot, and
            // null is a real value here — not a missing key. `??` would
            // treat it as missing and restore the old value, so the
            // removal could never go live.
            'title' => array_key_exists('title', $fields) ? $fields['title'] : $notice->title,
            'label' => array_key_exists('label', $fields) ? $fields['label'] : $notice->label,
            'content_type' => $type,
            'body' => $fields['body'] ?? null,
            'image_media_id' => $imageId,
            'pdf_media_id' => $pdfId,
            'link_label' => $fields['link_label'] ?? null,
            'link_url' => $fields['link_url'] ?? null,
            'show_on' => $showOn,
            'starts_at' => $fields['starts_at'] ?? null,
            'ends_at' => $fields['ends_at'] ?? null,
            'is_active' => (bool) ($fields['is_active'] ?? true),
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    /**
     * A restore that changes the live content voids the stamped approval
     * (the flag was for the old content), so the restorer must hold
     * approval permission — restoring the content is their approval of
     * it — and the flag is stamped to them. Restoring identical content
     * leaves the flag alone.
     */
    private function assertFlagTypeRestorable(Committee|InvestorDocument|GovernanceContent|PopupNotice $record, User $actor, string $liveFingerprintBefore, string $key): void
    {
        $liveFingerprintAfter = ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));

        if ($liveFingerprintAfter === $liveFingerprintBefore) {
            return;
        }

        $record->forceFill([
            'approved_by' => null,
            'approved_at' => null,
        ])->save();

        app(MakerCheckerGate::class)->assertPublishable($record, $actor, false, $key);

        $record->forceFill([
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
        ])->save();
    }

    /**
     * @return array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, parent_uuid: string|null, design: array<string, mixed>|null}>
     */
    private function normalizePageBlocks(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $registry = app(BlockRegistry::class);
        $rows = [];

        foreach (array_values($blocks) as $index => $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['block_type'] ?? '');
            $config = is_array($block['config'] ?? null) ? $block['config'] : [];
            $design = is_array($block['design'] ?? null) ? $block['design'] : null;
            $definition = $registry->get($type);

            $rows[] = [
                'uuid' => is_string($block['uuid'] ?? null) && $block['uuid'] !== ''
                    ? $block['uuid']
                    : (string) Str::uuid(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => (int) ($block['schema_version'] ?? ($definition?->schemaVersion() ?? 1)),
                'config' => $config,
                'design' => $design,
                'label' => isset($block['label']) && is_string($block['label']) ? $block['label'] : null,
                'is_enabled' => (bool) ($block['is_enabled'] ?? true),
                'parent_uuid' => is_string($block['parent_uuid'] ?? null) && $block['parent_uuid'] !== ''
                    ? $block['parent_uuid']
                    : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array{uuid: string, block_type: string, sort_order: int, schema_version: int, config: array<string, mixed>, label: ?string, is_enabled: bool, parent_uuid: string|null, design: array<string, mixed>|null}>  $rows
     */
    private function syncPageBlocks(Page $page, array $rows, User $actor): void
    {
        $existing = $page->blocks()->get()->keyBy('uuid');
        $kept = [];

        foreach ($rows as $row) {
            $current = $existing->get($row['uuid']);

            // Foreign-page UUID ownership: a block UUID belonging to another
            // page must never be reassigned through an upsert.
            if ($current === null && PageBlock::query()
                ->where('uuid', $row['uuid'])
                ->where('page_id', '!=', $page->id)
                ->exists()) {
                throw new RuntimeException(sprintf(
                    'Block [%s] belongs to another page and cannot be restored to this page.',
                    $row['uuid'],
                ));
            }

            PageBlock::query()->updateOrCreate(
                ['uuid' => $row['uuid'], 'page_id' => $page->id],
                [
                    'block_type' => $row['block_type'],
                    'sort_order' => $row['sort_order'],
                    'schema_version' => $row['schema_version'],
                    'config' => $row['config'],
                    'design' => $row['design'],
                    'label' => $row['label'],
                    'is_enabled' => $row['is_enabled'],
                    'parent_uuid' => $row['parent_uuid'],
                    'created_by' => $current?->created_by ?? $actor->id,
                    'updated_by' => $actor->id,
                ],
            );

            $kept[] = $row['uuid'];
        }

        $page->blocks()->whereNotIn('uuid', $kept)->delete();
        $page->unsetRelation('blocks');
    }

    /**
     * @param  array<int, array{block_type: string, config: array<string, mixed>}>  $blockRows
     */
    private function syncPageMedia(Page $page, array $blockRows): void
    {
        $htmlIds = $page->content_type === Page::CONTENT_TYPE_HTML
            && is_string($page->content)
            && trim($page->content) !== ''
            ? app(PageMediaReferenceExtractor::class)->extract($page->content)
            : [];

        $this->media->sync($page, PageMediaReferenceExtractor::REFERENCE_FIELD, $htmlIds);

        $blockIds = [];
        $registry = app(BlockRegistry::class);

        foreach ($blockRows as $row) {
            $definition = $registry->get($row['block_type']);

            if ($definition === null) {
                continue;
            }

            try {
                $blockIds = [...$blockIds, ...$definition->mediaIds((array) $row['config'])];
            } catch (\Throwable) {
                continue;
            }
        }

        $blockIds = array_values(array_unique(array_map('intval', $blockIds)));
        sort($blockIds);

        $this->media->sync($page, Block::MEDIA_REFERENCE_FIELD, $blockIds);
    }
}
