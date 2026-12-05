<?php

namespace App\Http\Controllers\VisualEditor;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Http\Controllers\Controller;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Support\Documents\PageDocumentService;
use App\Support\Pages\PagePreviewSnapshot;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\ContentSnapshotFactory;
use App\Support\Revisions\PendingChanges;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Document endpoint for the Visual Editor.
 *
 * Loads a page's block document as JSON for the React editor canvas.
 * Save/persist, review workflow, publication and preview snapshot
 * operations belong to VE-5.
 */
final class DocumentController extends Controller
{
    public function __construct(
        private readonly PageDocumentService $documents,
        private readonly ReviewService $reviews,
        private readonly ReviewIntegrity $integrity,
        private readonly ReviewStatusResolver $reviewStatus,
        private readonly PagePreviewSnapshot $snapshots,
        private readonly PublicationRecorder $publicationRecorder,
        private readonly ContentRevisionRestorer $restorer,
    ) {}

    /**
     * Load a page's block document as JSON for the React editor canvas.
     *
     * A Changed page loads its pending edits, not the stale live blocks,
     * so the editor reopens exactly what was last saved.
     */
    public function __invoke(Page $page): JsonResponse
    {
        abort_unless(Gate::allows(Permissions::PAGES_UPDATE, $page), 403);

        // Legacy pages (content_type = 'html') have no page_blocks records
        // and are loaded with an empty blocks array so they can be opened
        // in the Visual Editor without mutating existing content.
        $blocks = $page->content_type === Page::CONTENT_TYPE_BLOCKS
            ? $this->documentBlocks($page)
            : [];

        return response()->json([
            'page' => [
                'id' => (int) $page->getKey(),
                'title' => $page->title,
                'slug' => $page->slug,
                'content_type' => $page->content_type,
                'content_version' => (int) $page->content_version,
                'template' => $page->template,
                'status' => $page->status,
            ],
            'blocks' => $blocks,
        ]);
    }

    /**
     * The blocks the editor opens: the pending edits while the page is
     * Changed, otherwise the live blocks.
     *
     * @return list<array<string, mixed>>
     */
    private function documentBlocks(Page $page): array
    {
        $pending = $page->isChanged() ? PendingChanges::pendingRevisionFor($page) : null;
        $snapshotBlocks = $pending !== null && is_array($pending->snapshot['blocks'] ?? null)
            ? $pending->snapshot['blocks']
            : null;

        if ($snapshotBlocks !== null) {
            return collect($snapshotBlocks)->map(static fn (array $block): array => [
                'uuid' => (string) $block['uuid'],
                'parent_uuid' => $block['parent_uuid'] ?? null,
                'block_type' => (string) $block['block_type'],
                'sort_order' => (int) ($block['sort_order'] ?? 0),
                'schema_version' => (int) ($block['schema_version'] ?? 1),
                'config' => is_array($block['config'] ?? null) ? $block['config'] : [],
                'design' => is_array($block['design'] ?? null) ? $block['design'] : null,
                'label' => $block['label'] ?? null,
                'is_enabled' => (bool) ($block['is_enabled'] ?? true),
            ])->values()->all();
        }

        return $page->blocks()->get()->map(function ($block) {
            return [
                'uuid' => (string) $block->uuid,
                'parent_uuid' => $block->parent_uuid,
                'block_type' => (string) $block->block_type,
                'sort_order' => (int) $block->sort_order,
                'schema_version' => (int) $block->schema_version,
                'config' => is_array($block->config) ? $block->config : [],
                'design' => is_array($block->design) ? $block->design : null,
                'label' => $block->label,
                'is_enabled' => (bool) $block->is_enabled,
            ];
        })->values()->all();
    }

    /**
     * Save a draft document. Delegates to PageDocumentService::saveDraft()
     * which validates, locks the page, checks ETag concurrency, persists
     * the block tree and appends an origin='save' revision.
     *
     * Request body: { blocks: [...], etag?: string }
     * Response: { revision_id, branch_id, content_version, etag }
     */
    public function save(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_UPDATE, $page), 403);

        $validated = $request->validate([
            'blocks' => 'required|array',
            'blocks.*.uuid' => 'required|string',
            'blocks.*.parent_uuid' => 'nullable|string',
            'blocks.*.block_type' => 'required|string',
            'blocks.*.sort_order' => 'required|integer',
            'blocks.*.schema_version' => 'required|integer',
            'blocks.*.config' => 'required|array',
            'blocks.*.design' => 'nullable|array',
            'blocks.*.label' => 'nullable|string',
            'blocks.*.is_enabled' => 'required|boolean',
            'etag' => 'nullable|string',
        ]);

        try {
            $result = $this->documents->saveDraft(
                $page,
                $request->user(),
                $validated,
                $validated['etag'] ?? null,
            );

            return response()->json($result);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->errors(),
            ], 422);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        }
    }

    /**
     * Store a nonce-bound preview snapshot of the current validated draft.
     * The nonce is returned to the editor, which opens the preview iframe
     * with ?state=nonce. The existing PagePreviewController renders it.
     *
     * Request body: { page: {...}, blocks: [...] }
     * Response: { nonce, preview_url }
     */
    public function previewSnapshot(Request $request, Page $page): JsonResponse
    {
        abort_unless(Gate::allows('view', $page), 403);

        $validated = $request->validate([
            'page' => 'required|array',
            'page.id' => 'required|integer',
            'page.title' => 'required|string|max:255',
            'page.slug' => 'required|string|max:255',
            'page.content_type' => 'required|string|in:html,blocks',
            'page.content_version' => 'required|integer',
            'page.template' => 'nullable|string|max:255',
            'blocks' => 'required|array',
        ]);

        $snapshot = array_merge($validated['page'], [
            'blocks' => array_values($validated['blocks']),
        ]);

        $nonce = $this->snapshots->store((int) $page->getKey(), $snapshot);

        return response()->json([
            'nonce' => $nonce,
            'preview_url' => route('admin.pages.preview', $page).'?state='.$nonce.'&embed=1',
        ]);
    }

    /**
     * Submit the active branch head for review.
     * Delegates to PageDocumentService::submitForReview().
     *
     * Request body: { summary?: string }
     * Response: { revision_id, review_id, decision }
     */
    public function submit(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_SUBMIT_REVIEW, $page), 403);

        $validated = $request->validate([
            'summary' => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->documents->submitForReview(
                $page,
                $request->user(),
                $validated['summary'] ?? null,
            );

            return response()->json([
                'revision_id' => $result['revision']->getKey(),
                'revision_number' => $result['revision']->revision_number,
                'review_id' => $result['review']->getKey(),
                'decision' => $result['review']->decision,
            ]);
        } catch (ReviewWorkflowException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (ValidationException $e) {
            // The completeness gate (incomplete blocks) reports here.
            return response()->json([
                'message' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Approve the pending review submission (maker-checker enforced).
     * Delegates to ReviewService::approve().
     *
     * Request body: { comments?: string }
     * Response: { review_id, decision, revision_id }
     */
    public function approve(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_APPROVE, $page), 403);

        $validated = $request->validate([
            'comments' => 'nullable|string|max:1000',
        ]);

        try {
            $review = $this->reviews->approve(
                $page,
                $request->user(),
                $validated['comments'] ?? null,
            );

            return response()->json([
                'review_id' => $review->getKey(),
                'decision' => $review->decision,
                'revision_id' => $review->revision_id,
            ]);
        } catch (ReviewWorkflowException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Request changes on the pending review submission.
     * Delegates to ReviewService::requestChanges().
     *
     * Request body: { comments: string }
     * Response: { review_id, decision, revision_id }
     */
    public function requestChanges(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_REJECT_REVIEW, $page), 403);

        $validated = $request->validate([
            'comments' => 'required|string|max:1000',
        ]);

        try {
            $review = $this->reviews->requestChanges(
                $page,
                $request->user(),
                $validated['comments'],
            );

            return response()->json([
                'review_id' => $review->getKey(),
                'decision' => $review->decision,
                'revision_id' => $review->revision_id,
            ]);
        } catch (ReviewWorkflowException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Publish the exact approved revision, or the pending edits of a
     * Changed page.
     *
     * Only authorized publishers (PAGES_PUBLISH) may publish. The content
     * must match an approved revision fingerprint (ReviewIntegrity gate).
     * Publication atomically restores the approved revision snapshot into
     * the live record, then sets status to published, all in one
     * transaction with an audit event.
     *
     * A Changed page publishes through PublicationService::publishChanges():
     * approval is checked against the pending fingerprint (ReviewIntegrity
     * reads the effective fingerprint), the pending revision is applied to
     * the live record, and the original published_at is kept.
     *
     * Response: { status, published_at, event_id }
     */
    public function publish(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_PUBLISH, $page), 403);

        if ($page->isChanged()) {
            try {
                $this->integrity->assertPublishable($page, 'data.content');

                app(PublicationService::class)->publishChanges($page, $request->user());
            } catch (ValidationException $e) {
                return response()->json([
                    'message' => $e->errors(),
                ], 422);
            }

            $page->refresh();

            return response()->json([
                'status' => $page->status,
                'published_at' => $page->published_at?->toISOString(),
                'event_id' => $page->publicationEvents()->latest('id')->first()?->getKey(),
            ]);
        }

        if (! $page->isDraft() && ! $page->isScheduled()) {
            return response()->json([
                'message' => 'Only draft, scheduled or changed pages can be published.',
            ], 422);
        }

        // Publication must apply the exact approved revision, not whatever
        // happens to be on the page record at this moment. Find the
        // approved revision whose fingerprint matches current content.
        $approvedRevision = $this->findApprovedRevisionMatching($page);

        if ($approvedRevision === null) {
            return response()->json([
                'message' => 'No approved revision matches the current content. Submit for review and approval first.',
            ], 422);
        }

        $beforeStatus = $page->status->value;
        $beforePublishedAt = $page->published_at;

        DB::transaction(function () use ($page, $request, $approvedRevision, $beforeStatus, $beforePublishedAt): void {
            // Atomically apply the exact approved revision snapshot to the
            // live record. This restores content, blocks and media references
            // from the approved snapshot and appends a restore revision.
            $this->restorer->restore($approvedRevision, $request->user());

            // Re-fetch the page after the restore (it may have been modified).
            $page->refresh();

            $page->forceFill([
                'status' => PageStatus::Published->value,
                'published_at' => now(),
                'updated_by' => $request->user()->getKey(),
            ])->save();

            $this->publicationRecorder->recordStatusChange(
                $page,
                $beforeStatus,
                PageStatus::Published->value,
                $beforePublishedAt,
                now(),
                $request->user(),
            );
        });

        $page->refresh();

        return response()->json([
            'status' => $page->status,
            'published_at' => $page->published_at?->toISOString(),
            'event_id' => $page->publicationEvents()->latest('id')->first()?->getKey(),
        ]);
    }

    /**
     * Find the approved revision whose snapshot fingerprint matches the
     * current page content, or null if none exists.
     */
    private function findApprovedRevisionMatching(Page $page): ?ContentRevision
    {
        $fingerprint = ContentFingerprint::of(
            app(ContentSnapshotFactory::class)->forPage($page)
        );

        $approved = ContentReview::query()
            ->where('reviewable_type', $page->getMorphClass())
            ->where('reviewable_id', $page->getKey())
            ->where('decision', ReviewDecision::Approved->value)
            ->with('revision')
            ->latest('id')
            ->first();

        if ($approved === null) {
            return null;
        }

        return $approved->revision->fingerprint === $fingerprint
            ? $approved->revision
            : null;
    }

    /**
     * Return the current review status summary for the page.
     *
     * Response: { status, label, current, submitted_revision, approved_revision }
     */
    public function reviewStatus(Page $page): JsonResponse
    {
        abort_unless(Gate::allows('view', $page), 403);

        $status = $this->reviewStatus->forRecord($page);

        return response()->json($status);
    }

    /**
     * List the page's content revisions, newest first (latest 25).
     *
     * The editor's Revisions menu renders this list. Restore itself is a
     * separate, permission-gated action below — listing never mutates.
     *
     * Response: { revisions: [{ id, revision_number, summary, origin, created_at, author_name }] }
     */
    public function revisions(Page $page): JsonResponse
    {
        abort_unless(Gate::allows('view', $page), 403);

        $revisions = ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->with('author:id,name')
            ->orderByDesc('revision_number')
            ->limit(25)
            ->get();

        return response()->json([
            'revisions' => $revisions->map(static fn (ContentRevision $revision): array => [
                'id' => (int) $revision->getKey(),
                'revision_number' => (int) $revision->revision_number,
                'summary' => $revision->summary,
                'origin' => $revision->origin,
                'created_at' => $revision->created_at?->toISOString(),
                'author_name' => $revision->author?->name,
            ])->values()->all(),
        ]);
    }

    /**
     * Restore a historical revision as the current draft (server-side).
     *
     * Reuses the existing ContentRevisionRestorer — the same restore the
     * Filament history page performs — and appends a restore revision, so
     * the restore itself is part of the audit trail. The restored content
     * is a draft: it still needs review and approval before it can publish.
     *
     * Request body: { revision_id: int }
     * Response: { revision_id, content_version, etag }
     */
    public function restore(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::REVISIONS_RESTORE, $page), 403);

        $validated = $request->validate([
            'revision_id' => ['required', 'integer'],
        ]);

        $revision = ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->findOrFail((int) $validated['revision_id']);

        $this->restorer->restore($revision, $request->user());

        $page->refresh();

        $latest = $page->revisions()->latest('revision_number')->first();

        return response()->json([
            'revision_id' => $latest !== null ? (int) $latest->getKey() : (int) $revision->getKey(),
            'content_version' => (int) $page->content_version,
            'etag' => $latest?->fingerprint,
        ]);
    }

    /**
     * Issue a time-limited signed preview URL for the saved draft.
     *
     * The URL is valid for 7 days and still requires an authenticated
     * admin user — it is a shareable link for reviewers, not a public URL.
     * Unsigned or tampered links are rejected with 403 by the `signed`
     * middleware on the preview route.
     *
     * Response: { preview_url, expires_at }
     */
    public function previewLink(Page $page): JsonResponse
    {
        abort_unless(Gate::allows('view', $page), 403);

        $expiresAt = now()->addDays(7);

        return response()->json([
            'preview_url' => URL::temporarySignedRoute(
                'pages.preview.signed',
                $expiresAt,
                ['page' => $page->getKey()],
            ),
            'expires_at' => $expiresAt->toISOString(),
        ]);
    }
}
