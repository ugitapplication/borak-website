<?php

namespace App\Http\Controllers\VisualEditor;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Documents\PageDocumentService;
use App\Support\Pages\PagePreviewSnapshot;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
    ) {}

    /**
     * Load a page's block document as JSON for the React editor canvas.
     */
    public function __invoke(Page $page): JsonResponse
    {
        if (! $page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            return response()->json([
                'error' => 'Visual Editor requires a blocks-based page.',
            ], 422);
        }

        abort_unless(Gate::allows(Permissions::PAGES_UPDATE, $page), 403);

        $blocks = $page->blocks()->get()->map(function ($block) {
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
     * Publish the exact approved revision.
     *
     * Only authorized publishers (PAGES_PUBLISH) may publish. The content
     * must match an approved revision fingerprint (ReviewIntegrity gate).
     * Publication is atomic: status + published_at + audit event in one
     * transaction.
     *
     * Response: { status, published_at, event_id }
     */
    public function publish(Request $request, Page $page): JsonResponse
    {
        abort_unless($request->user()->can(Permissions::PAGES_PUBLISH, $page), 403);

        if (! $page->isDraft() && ! $page->isScheduled()) {
            return response()->json([
                'message' => 'Only draft or scheduled pages can be published.',
            ], 422);
        }

        try {
            // Publication-time integrity gate: content must match an
            // approved revision fingerprint.
            $this->integrity->assertPublishable($page, 'content');
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->errors(),
            ], 422);
        }

        $beforeStatus = $page->status->value;
        $beforePublishedAt = $page->published_at;

        DB::transaction(function () use ($page, $request, $beforeStatus, $beforePublishedAt): void {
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
}
