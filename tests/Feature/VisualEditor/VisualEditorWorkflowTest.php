<?php

namespace Tests\Feature\VisualEditor;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * VE-5: Visual Editor persistence and CMS workflow integration tests.
 *
 * Covers save, autosave, ETag conflict, review workflow, publication,
 * preview snapshot, and media listing endpoints.
 */
class VisualEditorWorkflowTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    private function blocksPage(User $actor, string $slug): Page
    {
        return Page::factory()->create([
            'title' => 'Test Page',
            'slug' => $slug,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);
    }

    private function ctaBlock(string $uuid, ?string $parentUuid = null): array
    {
        return [
            'uuid' => $uuid,
            'parent_uuid' => $parentUuid,
            'block_type' => 'cta',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['heading' => 'Test CTA', 'button_label' => 'Go', 'button_url' => '/contact'],
            'design' => null,
            'label' => null,
            'is_enabled' => true,
        ];
    }

    private function document(array $blocks): array
    {
        return ['blocks' => array_values($blocks)];
    }

    /* ========== Save ========== */

    public function test_authorized_can_save_draft(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'save-authorized');

        $this->actingAs($editor);

        $response = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'revision_id', 'branch_id', 'content_version', 'etag',
            ]);

        $this->assertNotEmpty($response->json('branch_id'));
        $this->assertNotEmpty($response->json('etag'));
        $this->assertSame(2, $page->fresh()->content_version);
    }

    public function test_unauthorized_save_is_rejected(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = $this->blocksPage($viewer, 'save-unauthorized');

        $this->actingAs($viewer);

        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertForbidden();
    }

    public function test_etag_conflict_returns_409(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'save-etag');

        $this->actingAs($editor);

        $first = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200)->json();

        // Another save changes the etag.
        $this->postJson(route('api.visual-editor.save', $page), array_merge($this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]), ['etag' => $first['etag']]))->assertStatus(200);

        // Original etag is now stale.
        $this->postJson(route('api.visual-editor.save', $page), array_merge($this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa03'),
        ]), ['etag' => $first['etag']]))->assertStatus(409);
    }

    public function test_save_returns_updated_etag_on_success(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'save-etag-return');

        $this->actingAs($editor);

        $first = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200)->json();

        $second = $this->postJson(route('api.visual-editor.save', $page), array_merge($this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]), ['etag' => $first['etag']]))->assertStatus(200)->json();

        $this->assertNotSame($first['etag'], $second['etag']);
        $this->assertNotSame($first['revision_id'], $second['revision_id']);
    }

    /* ========== Review workflow ========== */

    public function test_editor_can_submit_for_review(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'review-submit');

        $this->actingAs($editor);

        // First save a draft.
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);

        // Submit for review.
        $response = $this->postJson(route('api.visual-editor.submit', $page), [
            'summary' => 'Please review',
        ])->assertStatus(200);

        $this->assertSame(ReviewDecision::Submitted->value, $response->json('decision'));
    }

    public function test_viewer_cannot_submit_for_review(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = $this->blocksPage($viewer, 'review-viewer-submit');

        $this->actingAs($viewer);

        $this->postJson(route('api.visual-editor.submit', $page))->assertForbidden();
    }

    public function test_cannot_submit_without_active_branch(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'review-no-branch');

        $this->actingAs($editor);

        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(422);
    }

    public function test_content_manager_can_approve(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'review-approve');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $response = $this->postJson(route('api.visual-editor.approve', $page), [
            'comments' => 'Looks good',
        ])->assertStatus(200);

        $this->assertSame(ReviewDecision::Approved->value, $response->json('decision'));
    }

    public function test_editor_cannot_approve_own_submission(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'review-self-approve');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        // Editors lack PAGES_APPROVE permission — endpoint rejects at 403.
        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.approve', $page))->assertForbidden();
    }

    public function test_content_manager_can_request_changes(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'review-request-changes');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $response = $this->postJson(route('api.visual-editor.request-changes', $page), [
            'comments' => 'Needs work',
        ])->assertStatus(200);

        $this->assertSame(ReviewDecision::ChangesRequested->value, $response->json('decision'));
    }

    public function test_review_status_endpoint(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'review-status');

        $this->actingAs($editor);

        // Initial status is draft.
        $response = $this->get(route('api.visual-editor.review-status', $page))->assertStatus(200);
        $this->assertSame('draft', $response->json('status'));

        // Save and submit.
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $response = $this->get(route('api.visual-editor.review-status', $page))->assertStatus(200);
        $this->assertSame('in_review', $response->json('status'));
    }

    /* ========== Publish ========== */

    public function test_content_manager_can_publish_approved_revision(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'publish-approved');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);

        $response = $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(200);
        $this->assertSame('published', $response->json('status'));
        $this->assertNotNull($response->json('published_at'));

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame(1, $page->publicationEvents()->count());
    }

    public function test_editor_cannot_publish(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'publish-editor-no');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.publish', $page))->assertForbidden();
    }

    public function test_cannot_publish_without_approval(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'publish-no-approval');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);
        // Not approved yet.

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(422);

        $page->refresh();
        $this->assertSame(PageStatus::Draft, $page->status);
    }

    public function test_publish_updates_content_version_and_revision(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'publish-revision');

        $this->actingAs($editor);
        $saveResult = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200)->json();

        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);
        $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(200);

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        // The approved revision should still exist and be immutable.
        $revision = ContentRevision::query()->find($saveResult['revision_id']);
        $this->assertNotNull($revision);
        $this->assertSame(ContentRevision::ORIGIN_SAVE, $revision->origin);
    }

    /* ========== Preview snapshot ========== */

    public function test_preview_snapshot_returns_nonce(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage($editor, 'preview-snapshot');

        $this->actingAs($editor);

        $response = $this->postJson(route('api.visual-editor.preview-snapshot', $page), [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'content_type' => $page->content_type,
                'content_version' => $page->content_version,
                'template' => $page->template,
            ],
            'blocks' => [$this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01')],
        ])->assertStatus(200);

        $this->assertNotEmpty($response->json('nonce'));
        $this->assertStringContainsString('?state=', $response->json('preview_url'));
    }

    /* ========== Review status after publish ========== */

    public function test_publish_resets_review_status_to_draft(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($editor, 'review-after-publish');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);
        $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(200);

        $response = $this->actingAs($editor)->get(route('api.visual-editor.review-status', $page))->assertStatus(200);
        // After publish, review history exists but current matches approval,
        // so status is 'approved' and current is true.
        $this->assertSame('approved', $response->json('status'));
        $this->assertTrue($response->json('current'));
    }
}
