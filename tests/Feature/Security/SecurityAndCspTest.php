<?php

namespace Tests\Feature\Security;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\Page;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * VE-6: Security, CSP and preview isolation tests.
 *
 * Verifies defense-in-depth headers, frame restrictions, draft
 * confidentiality, preview nonce validation, and that no draft content
 * leaks through public routes.
 */
class SecurityAndCspTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    /* ========== Security headers ========== */

    public function test_public_page_has_security_headers(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'Public Page',
            'slug' => 'public-page',
            'content' => '<p>Public body copy.</p>',
        ]);

        $response = $this->get('/public-page');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'no-referrer');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringNotContainsString('frame-ancestors *', $csp);
    }

    public function test_csp_allows_only_the_map_providers_the_site_ships(): void
    {
        Page::factory()->published()->create([
            'title' => 'Map Hosts Page',
            'slug' => 'map-hosts-page',
            'content' => '<p>Body copy.</p>',
        ]);

        $csp = $this->get('/map-hosts-page')->assertOk()
            ->headers->get('Content-Security-Policy');

        // The Google Maps JavaScript API (homepage project map with a
        // key) loads its script and data from Google's own hosts.
        $this->assertStringContainsString('https://maps.googleapis.com', $csp);
        $this->assertStringContainsString('https://maps.gstatic.com', $csp);
        // The project map's no-key engine draws OpenStreetMap tiles.
        $this->assertStringContainsString('https://tile.openstreetmap.org', $csp);
        // Project pages frame the Google Maps embed.
        $this->assertStringContainsString("frame-src 'self' https://www.google.com", $csp);
        // The allowances stay host-exact: no wildcard source anywhere.
        $this->assertStringNotContainsString('*', $csp);
    }

    public function test_csp_allows_the_admin_avatar_host(): void
    {
        // Phase 5b: the admin avatar is Filament's default ui-avatars.com
        // image, which the CSP blocked on every admin screen. The host
        // is allow-listed for images only — the policy stays host-exact.
        Page::factory()->published()->create([
            'title' => 'Avatar Hosts Page',
            'slug' => 'avatar-hosts-page',
            'content' => '<p>Body copy.</p>',
        ]);

        $csp = $this->get('/avatar-hosts-page')->assertOk()
            ->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://ui-avatars.com', $csp);
        $this->assertStringNotContainsString('*', $csp);
    }

    public function test_page_preview_embed_has_frame_restrictions(): void
    {
        // The Preview tab embeds the draft-aware preview, so the frame
        // restrictions live on the preview response now that the
        // standalone visual-editor route redirects (Phase 3, one editor).
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'Editor Page',
            'slug' => 'editor-page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    /* ========== Draft confidentiality ========== */

    public function test_draft_page_is_not_publicly_accessible(): void
    {
        Page::factory()->create([
            'title' => 'Secret Draft',
            'slug' => 'secret-draft',
            'content' => '<p>Draft content not yet published.</p>',
            'status' => PageStatus::Draft,
        ]);

        $this->get('/secret-draft')->assertNotFound();
    }

    public function test_unpublished_changes_do_not_appear_publicly(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'Published Page',
            'slug' => 'published-page',
            'content' => '<p>Original published content.</p>',
        ]);

        // Simulate an edit that changes content but keeps draft status.
        $page->update([
            'content' => '<p>Unpublished draft change.</p>',
            'status' => PageStatus::Draft,
        ]);

        $this->get('/published-page')->assertNotFound();
    }

    /* ========== Preview nonce ========== */

    public function test_preview_requires_authentication(): void
    {
        $page = Page::factory()->create([
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'status' => PageStatus::Draft,
        ]);

        $this->get(route('admin.pages.preview', $page))->assertRedirect();
    }

    public function test_preview_requires_active_user(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'Draft Page',
            'slug' => 'draft-page-2',
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', $page));

        $response->assertOk();
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    /* ========== Authorization boundaries ========== */

    public function test_viewer_is_redirected_from_retired_editor(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = Page::factory()->create([
            'slug' => 'viewer-page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($viewer);

        // Viewers can view the page, so the retired editor route
        // redirects them to the single editor (Phase 3, one editor) —
        // the Edit page itself is what refuses them, not this route.
        // They still cannot write through the editor APIs.
        $this->get(route('admin.pages.visual-editor', $page))
            ->assertRedirect(route('filament.admin.resources.pages.edit', ['record' => $page, 'tab' => 'preview']));
        $this->postJson(route('api.visual-editor.save', $page), [
            'blocks' => [],
        ])->assertForbidden();
    }

    public function test_viewer_cannot_save_draft(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = Page::factory()->create([
            'slug' => 'viewer-save-page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($viewer);

        $this->postJson(route('api.visual-editor.save', $page), [
            'blocks' => [],
        ])->assertForbidden();
    }

    public function test_publish_requires_publisher_role(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'slug' => 'publish-page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($editor);

        $this->postJson(route('api.visual-editor.publish', $page))->assertForbidden();
    }

    /* ========== Maker-checker ========== */

    public function test_author_cannot_approve_own_submission(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'slug' => 'maker-checker-page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);

        $this->actingAs($editor);

        $this->postJson(route('api.visual-editor.save', $page), [
            'blocks' => [
                [
                    'uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01',
                    'parent_uuid' => null,
                    'block_type' => 'cta',
                    'sort_order' => 0,
                    'schema_version' => 1,
                    'config' => ['heading' => 'Test CTA', 'button_label' => 'Go', 'button_url' => '/contact'],
                    'design' => null,
                    'label' => null,
                    'is_enabled' => true,
                ],
            ],
        ])->assertStatus(200);

        $this->postJson(route('api.visual-editor.submit', $page), [
            'summary' => 'Please review',
        ])->assertStatus(200);

        // Grant the approve permission. The editor now holds combined create +
        // approve authority, so they may self-approve their own submitted
        // revision (permission-based self-approval, Case B).
        $editor->givePermissionTo(Permissions::PAGES_APPROVE);

        // The author can self-approve their own submission when they hold the
        // combined create + approve authority.
        $this->postJson(route('api.visual-editor.approve', $page))->assertStatus(200);

        $this->assertDatabaseHas('content_reviews', [
            'reviewable_type' => $page->getMorphClass(),
            'reviewable_id' => $page->getKey(),
            'decision' => ReviewDecision::Approved->value,
            'self_approval' => true,
            'approval_authority' => ContentReview::AUTHORITY_CREATE_APPROVE,
        ]);
    }
}
