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
 * Fix 1 (g): the Visual Editor pending path for live pages.
 *
 * A draft save on a Published page must never rewrite the live blocks:
 * it holds the edits as an origin='pending' revision and moves the page
 * to Changed. Loading a Changed page returns the pending blocks,
 * submitting sends the pending revision for review, and publishing a
 * Changed page applies the pending revision with approval checked
 * against the pending fingerprint.
 */
class VisualEditorPendingChangesTest extends TestCase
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

    private function ctaBlock(string $uuid, string $heading = 'Test CTA'): array
    {
        return [
            'uuid' => $uuid,
            'parent_uuid' => null,
            'block_type' => 'cta',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['heading' => $heading, 'button_label' => 'Go', 'button_url' => '/contact'],
            'design' => null,
            'label' => null,
            'is_enabled' => true,
        ];
    }

    private function document(array $blocks): array
    {
        return ['blocks' => array_values($blocks)];
    }

    /**
     * Drive a page through the full Visual Editor flow to Published,
     * with the given live CTA heading.
     */
    private function publishPage(User $editor, User $manager, string $slug, string $heading): Page
    {
        $page = $this->blocksPage($editor, $slug);

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', $heading),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);
        $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(200);

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);

        return $page;
    }

    public function test_save_draft_on_published_page_creates_pending_revision_and_leaves_live_blocks_unchanged(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-save', 'Live heading');

        $publishedAt = $page->published_at;
        $contentVersion = $page->content_version;

        $this->actingAs($editor);

        $response = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);

        // No draft branch on the pending path; the etag is the pending
        // revision's fingerprint.
        $this->assertNull($response->json('branch_id'));
        $this->assertNotEmpty($response->json('etag'));

        $page->refresh();
        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertTrue($page->published_at->equalTo($publishedAt));
        $this->assertSame($contentVersion, $page->content_version);

        // The live blocks are untouched — the public site is unchanged.
        $this->assertSame('Live heading', $page->blocks()->first()->config['heading']);

        $pending = ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->where('origin', ContentRevision::ORIGIN_PENDING)
            ->orderByDesc('revision_number')
            ->first();

        $this->assertNotNull($pending);
        $this->assertSame((int) $response->json('revision_id'), (int) $pending->getKey());
        $this->assertSame($response->json('etag'), $pending->fingerprint);
        $this->assertSame('Edited heading', $pending->snapshot['blocks'][0]['config']['heading']);

        // A repeat save with the returned etag reuses the same pending
        // revision instead of appending another one.
        $again = $this->postJson(route('api.visual-editor.save', $page), array_merge($this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]), ['etag' => $response->json('etag')]))->assertStatus(200);

        $this->assertSame((int) $response->json('revision_id'), (int) $again->json('revision_id'));
        $this->assertSame(1, ContentRevision::query()
            ->where('revisionable_type', $page->getMorphClass())
            ->where('revisionable_id', $page->getKey())
            ->where('origin', ContentRevision::ORIGIN_PENDING)
            ->count());
    }

    public function test_load_on_changed_page_returns_pending_blocks(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-load', 'Live heading');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);

        $response = $this->get(route('api.visual-editor.document', $page))->assertStatus(200);

        $this->assertSame('changed', $response->json('page.status'));
        $this->assertSame('Edited heading', $response->json('blocks.0.config.heading'));
    }

    public function test_submit_for_review_on_changed_page_submits_pending_revision(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-submit', 'Live heading');

        $this->actingAs($editor);
        $save = $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);

        $response = $this->postJson(route('api.visual-editor.submit', $page), [
            'summary' => 'Please review the new heading',
        ])->assertStatus(200);

        $this->assertSame(ReviewDecision::Submitted->value, $response->json('decision'));
        $this->assertSame((int) $save->json('revision_id'), (int) $response->json('revision_id'));

        // Submitting does not touch the live blocks either.
        $this->assertSame('Live heading', $page->fresh()->blocks()->first()->config['heading']);
        $this->assertSame(PageStatus::Changed, $page->fresh()->status);
    }

    public function test_publish_on_changed_page_applies_pending_revision_and_keeps_original_published_at(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-publish', 'Live heading');

        $publishedAt = $page->published_at;

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);

        $response = $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(200);

        $this->assertSame('published', $response->json('status'));
        $this->assertSame($publishedAt->toISOString(), $response->json('published_at'));

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertTrue($page->published_at->equalTo($publishedAt));
        $this->assertSame('Edited heading', $page->blocks()->first()->config['heading']);
    }

    public function test_publish_on_changed_page_is_blocked_without_approval_of_pending_content(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-publish-blocked', 'Live heading');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);
        // Submitted, but never approved: the pending fingerprint has no
        // approval, so publishing must refuse even though the old live
        // content was approved.
        $this->postJson(route('api.visual-editor.submit', $page))->assertStatus(200);

        $this->actingAs($manager);
        $this->postJson(route('api.visual-editor.publish', $page))->assertStatus(422);

        $page->refresh();
        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertSame('Live heading', $page->blocks()->first()->config['heading']);
    }

    public function test_saving_live_content_again_returns_changed_page_to_published(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->publishPage($editor, $manager, 'pending-revert', 'Live heading');

        $this->actingAs($editor);
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Edited heading'),
        ]))->assertStatus(200);
        $this->assertSame(PageStatus::Changed, $page->fresh()->status);

        // Reverting the edit in the editor leaves nothing pending.
        $this->postJson(route('api.visual-editor.save', $page), $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'Live heading'),
        ]))->assertStatus(200);

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('Live heading', $page->blocks()->first()->config['heading']);
    }
}
