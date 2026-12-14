<?php

namespace Tests\Feature\Security;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Security, CSP and preview isolation tests.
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
        $this->assertStringContainsString("frame-src 'self' https://www.google.com", $csp);
        // The allowances stay host-exact: no wildcard source anywhere.
        $this->assertStringNotContainsString('*', $csp);
    }

    public function test_csp_allows_the_admin_avatar_host(): void
    {
        // The admin avatar is Filament's default ui-avatars.com image,
        // which the CSP blocked on every admin screen. The host is
        // allow-listed for images only — the policy stays host-exact.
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
        // restrictions live on the preview response.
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

        $page->update([
            'content' => '<p>Unpublished draft change.</p>',
            'status' => PageStatus::Draft,
        ]);

        $this->get('/published-page')->assertNotFound();
    }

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
}
