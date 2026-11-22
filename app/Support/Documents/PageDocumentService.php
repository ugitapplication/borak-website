<?php

namespace App\Support\Documents;

use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\ContentSnapshotFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates Visual Editor document operations: save draft, resolve active
 * branch, submit for review.
 *
 * Drafts are stored as `origin='save'` content revisions identified by an
 * immutable `branch_id`. One active branch per (page, author). Submission is
 * the only branch-generation boundary; it closes the exact generation
 * containing the submitted revision.
 *
 * All write operations run inside a transaction with a row lock on the page
 * to serialize concurrent writers.
 */
final class PageDocumentService
{
    public function __construct(
        private readonly PageDocumentValidator $validator,
        private readonly PageDocumentPersister $persister,
        private readonly ContentRevisionRecorder $recorder,
        private readonly ReviewService $reviews,
    ) {}

    /**
     * Save a draft document for the given page and author.
     *
     * Creates (or reuses) a draft branch, persists the block tree, and
     * appends an `origin='save'` content revision. Returns the revision id,
     * branch id, content version and etag (the revision fingerprint).
     *
     * @param  array{blocks: list<array{uuid: string, parent_uuid?: string|null, block_type: string, sort_order?: int, config: array<string, mixed>, design?: array<string, mixed>|null, label?: string|null, is_enabled?: bool}>}  $document
     * @return array{revision_id: int, branch_id: string|null, content_version: int, etag: string}
     *
     * @throws ValidationException
     */
    public function saveDraft(Page $page, User $actor, array $document, ?string $etag = null): array
    {
        abort_unless($actor->can(Permissions::PAGES_UPDATE, $page), 403);

        if ($page->content_type !== Page::CONTENT_TYPE_BLOCKS) {
            throw ValidationException::withMessages([
                'content_type' => 'Visual Editor drafts require a blocks-based page.',
            ]);
        }

        $blocks = $document['blocks'] ?? [];

        // Validate the full document tree before touching the database.
        $this->validator->validateDocument($page, $blocks);

        // Draft saves are lenient: a block the author has just added is
        // usually half-filled, and a draft must be saveable in that state.
        // Structure (types, formats, ranges) is still enforced; only
        // emptiness is excused. Completeness is enforced at
        // submit-for-review by assertBlocksPublishable().
        $validatedBlocks = [];

        foreach ($blocks as $index => $block) {
            $validated = $this->validator->validateBlockPayload(
                $block['block_type'],
                $block['config'] ?? [],
                $block['design'] ?? null,
                strict: false,
            );

            $validatedBlocks[] = array_merge($block, [
                'config' => $validated['config'],
                'design' => $validated['design'],
            ]);
        }

        return DB::transaction(function () use ($page, $actor, $validatedBlocks, $etag): array {
            // Re-read the page under lock to serialize concurrent writers.
            $locked = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();

            // Optimistic concurrency: reject if the client's etag doesn't
            // match the latest revision fingerprint.
            if ($etag !== null) {
                $latest = $locked->revisions()->latest('revision_number')->first();
                $latestFingerprint = $latest?->fingerprint;

                if ($latestFingerprint !== null && $etag !== $latestFingerprint) {
                    throw new HttpResponseException(
                        response()->json([
                            'message' => 'Document has been modified by another session. Re-fetch and retry.',
                        ], 409),
                    );
                }
            }

            // Resolve the active branch head for this author on this page.
            $branchHead = $this->resolveActiveBranch($locked, $actor);

            // A submitted branch head is immutable: start a new generation.
            if ($branchHead !== null && $branchHead->latestDecision() === ReviewDecision::Submitted) {
                $branchHead = null;
            }

            // Resolve the canonical baseline by fingerprint match.
            $canonical = $this->resolveCanonicalBaseline($locked);
            $baseRevisionId = $canonical?->id;

            // Determine the branch id: reuse the existing branch, or start
            // a new generation with a fresh uuid.
            if ($branchHead !== null && $branchHead->branch_id !== null) {
                $branchId = $branchHead->branch_id;
            } else {
                $branchId = (string) Str::uuid();
            }

            // Persist the block tree (upsert by uuid with page-ownership
            // check, delete removed, sync media, increment content_version).
            $this->persister->persist($locked, $validatedBlocks, $actor->getKey());

            // Append the draft revision. The recorder snapshots the page
            // (including persisted blocks) under its own row lock.
            $revision = $this->recorder->record(
                $locked,
                $actor,
                'Draft saved',
                ContentRevision::ORIGIN_SAVE,
                $branchId,
                $baseRevisionId,
            );

            if ($revision === null) {
                // Content unchanged since last revision: no new revision.
                // Re-fetch the latest revision to report its ids. Do not
                // modify the existing immutable revision — append-only history
                // is preserved even when the branch metadata differs.
                $revision = $locked->fresh()->revisions()->latest('revision_number')->firstOrFail();
            }

            $locked->refresh();

            return [
                'revision_id' => (int) $revision->getKey(),
                'branch_id' => $branchId,
                'content_version' => (int) $locked->content_version,
                'etag' => $revision->fingerprint,
            ];
        });
    }

    /**
     * Resolve the active branch head for a (page, author) pair.
     *
     * Groups `origin='save'` revisions by `branch_id`. A generation is
     * closed when its head revision has a `Submitted` review. The active
     * branch is the head of the latest open generation.
     */
    public function resolveActiveBranch(Page $page, User $actor): ?ContentRevision
    {
        $revisions = ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->where('author_id', $actor->getKey())
            ->where('origin', ContentRevision::ORIGIN_SAVE)
            ->whereNotNull('branch_id')
            ->with('reviews')
            ->orderBy('revision_number')
            ->get();

        if ($revisions->isEmpty()) {
            return null;
        }

        $groups = $revisions->groupBy('branch_id');
        $openGroups = [];

        foreach ($groups as $branchId => $group) {
            /** @var EloquentCollection<int, ContentRevision> $group */
            $head = $group->last();

            // A generation is closed when its head has a Submitted review.
            if ($head->latestDecision() === ReviewDecision::Submitted) {
                continue;
            }

            $openGroups[$branchId] = $head;
        }

        if ($openGroups === []) {
            return null;
        }

        // Return the head of the latest open generation (highest revision_number).
        return collect($openGroups)->values()->last();
    }

    /**
     * Resolve the canonical baseline revision for a page by matching the
     * current page fingerprint against revision fingerprints.
     */
    public function resolveCanonicalBaseline(Page $page): ?ContentRevision
    {
        $fingerprint = ContentFingerprint::of(
            app(ContentSnapshotFactory::class)->forPage($page),
        );

        return ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->where('fingerprint', $fingerprint)
            ->orderByDesc('revision_number')
            ->first();
    }

    /**
     * Check whether a branch head is stale relative to the canonical
     * baseline. A branch is stale when its base_revision_id differs from
     * the canonical baseline revision id.
     */
    public function isBranchStale(Page $page, ContentRevision $branchHead): bool
    {
        $canonical = $this->resolveCanonicalBaseline($page);

        if ($canonical === null) {
            return false; // No canonical baseline, nothing to be stale against.
        }

        // A branch created before any publication (base_revision_id = null)
        // is stale once a canonical baseline exists.
        if ($branchHead->base_revision_id === null) {
            return true;
        }

        return (int) $branchHead->base_revision_id !== (int) $canonical->getKey();
    }

    /**
     * Submit the active branch head for review, closing that generation.
     *
     * The branch head revision (origin 'save') receives a `Submitted`
     * review. It becomes immutable; the next saveDraft starts a new
     * generation with a new branch_id.
     *
     * @return array{revision: ContentRevision, review: ContentReview}
     */
    public function submitForReview(Page $page, User $actor, ?string $summary = null): array
    {
        abort_unless($actor->can(Permissions::PAGES_SUBMIT_REVIEW, $page), 403);

        $branchHead = $this->resolveActiveBranch($page, $actor);

        if ($branchHead === null) {
            throw new ReviewWorkflowException('There is no active draft branch to submit.');
        }

        if ($branchHead->latestDecision() === ReviewDecision::Submitted) {
            throw new ReviewWorkflowException('This branch is already awaiting review.');
        }

        // Completeness gate: draft saves are lenient, so an incomplete
        // block can sit in the draft — but nothing may enter review (and
        // therefore nothing may publish) until every enabled block is
        // complete. The branch head's snapshot is what is submitted, so
        // that is what is validated. HTML pages have no blocks and skip
        // this gate.
        if ($page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            $snapshotBlocks = $branchHead->snapshot['blocks'] ?? null;

            if (! is_array($snapshotBlocks)) {
                throw new ReviewWorkflowException('This branch has no blocks to submit.');
            }

            $this->validator->assertBlocksPublishable($snapshotBlocks);
        }

        return $this->reviews->submit($page, $actor, $summary, $branchHead);
    }
}
