<?php

namespace Tests\Feature\Blocks;

use App\Models\Page;
use App\Models\Project;
use App\Models\User;
use App\Support\Pages\PagePreviewSnapshot;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PagePreviewTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_preview_requires_authentication(): void
    {
        $page = Page::factory()->create();

        $this->get(route('admin.pages.preview', $page))->assertRedirect();
    }

    public function test_preview_requires_the_page_view_permission(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create();

        $this->actingAs($user);

        $this->get(route('admin.pages.preview', $page))->assertForbidden();
    }

    public function test_preview_shell_exposes_device_modes_and_noindex(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'Saved Shell Title']);

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('Saved Shell Title')
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Desktop')
            ->assertSee('Tablet')
            ->assertSee('Mobile')
            ->assertSee('Last saved version')
            ->assertSee(route('admin.pages.preview', ['page' => $page, 'embed' => 1]), false);
    }

    public function test_preview_shell_uses_noindex_and_no_store_headers(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', $page));

        $this->assertSame('no-store, private', $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }

    public function test_preview_shell_links_back_to_the_editor(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee(route('filament.admin.resources.pages.edit', ['record' => $page]), false);
    }

    public function test_embed_mode_renders_the_page_without_the_shell_toolbar(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'Embedded Preview Title']);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));

        $response->assertOk();
        $response->assertSee('Embedded Preview Title');
        $response->assertSee('noindex, nofollow', false);
        $this->assertStringNotContainsString('preview-toolbar', (string) $response->getContent());
    }

    public function test_fresh_snapshot_renders_the_unsaved_draft_state(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'Persisted Title',
            'content' => '<p>Persisted body.</p>',
        ]);

        $nonce = app(PagePreviewSnapshot::class)->store($page->id, [
            'title' => 'Unsaved Draft Headline',
            'slug' => $page->slug,
            'excerpt' => null,
            'content' => '<p>Unsaved body copy.</p>',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'blocks' => [],
        ]);

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', ['page' => $page, 'state' => $nonce, 'embed' => 1]))
            ->assertOk()
            ->assertSee('Unsaved Draft Headline')
            ->assertSee('Unsaved body copy.')
            ->assertDontSee('Persisted body.');
    }

    public function test_shell_flags_when_the_draft_snapshot_is_being_shown(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $nonce = app(PagePreviewSnapshot::class)->store($page->id, [
            'title' => 'Shell Draft Title',
            'slug' => $page->slug,
            'excerpt' => null,
            'content' => '<p>Body.</p>',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'blocks' => [],
        ]);

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', ['page' => $page, 'state' => $nonce]))
            ->assertOk()
            ->assertSee('Unsaved changes')
            ->assertSee('state='.$nonce, false);
    }

    public function test_stale_or_forged_snapshots_fall_back_to_the_saved_version(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'Saved Fallback Title',
            'content' => '<p>Saved fallback body.</p>',
        ]);

        $this->actingAs($editor);

        $forged = '11111111-1111-1111-1111-111111111111';

        $this->get(route('admin.pages.preview', ['page' => $page, 'state' => $forged]))
            ->assertOk()
            ->assertSee('Saved Fallback Title')
            ->assertSee('expired');

        $this->get(route('admin.pages.preview', ['page' => $page, 'state' => $forged, 'embed' => 1]))
            ->assertOk()
            ->assertSee('Saved Fallback Title');
    }

    public function test_snapshot_bound_to_one_page_is_not_rendered_for_another(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $pageA = Page::factory()->create(['title' => 'Page A Saved']);
        $pageB = Page::factory()->create(['title' => 'Page B Saved']);

        $nonce = app(PagePreviewSnapshot::class)->store($pageA->id, [
            'title' => 'Page A Unsaved Draft',
            'slug' => $pageA->slug,
            'excerpt' => null,
            'content' => '<p>Unsaved body.</p>',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'blocks' => [],
        ]);

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', ['page' => $pageB, 'state' => $nonce, 'embed' => 1]))
            ->assertOk()
            ->assertSee('Page B Saved')
            ->assertDontSee('Page A Unsaved Draft');
    }

    public function test_draft_blocks_page_preview_renders_validated_blocks_only(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'Blocks Draft Page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        $nonce = app(PagePreviewSnapshot::class)->store($page->id, [
            'title' => 'Blocks Draft Page',
            'slug' => $page->slug,
            'excerpt' => null,
            'content' => null,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'default',
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'blocks' => [
                [
                    'block_type' => 'cta',
                    'sort_order' => 0,
                    'schema_version' => 1,
                    'config' => ['heading' => 'Snapshot CTA Marker', 'description' => null, 'button_label' => 'Marker button', 'button_url' => '/contact'],
                    'label' => null,
                    'is_enabled' => true,
                ],
                [
                    'block_type' => 'cta',
                    'sort_order' => 1,
                    'schema_version' => 1,
                    'config' => ['heading' => 'Forged Scriptable CTA', 'description' => null, 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)'],
                    'label' => null,
                    'is_enabled' => true,
                ],
            ],
        ]);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', ['page' => $page, 'state' => $nonce, 'embed' => 1]));

        $response->assertOk()
            ->assertSee('Snapshot CTA Marker')
            ->assertDontSee('Forged Scriptable CTA');

        $this->assertStringNotContainsString('javascript:alert(1)', (string) $response->getContent());
    }

    public function test_unauthenticated_preview_never_renders_draft_content(): void
    {
        $page = Page::factory()->create(['title' => 'Confidential Draft']);

        $response = $this->get(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));

        $this->assertContains($response->getStatusCode(), [302, 401, 403]);
        $this->assertStringNotContainsString('Confidential Draft', (string) $response->getContent());
    }

    public function test_html_homepage_preview_includes_the_public_featured_projects(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $home = Page::factory()->create([
            'title' => 'Homepage Preview',
            'slug' => 'home',
            'content' => '<p>Homepage preview body.</p>',
        ]);

        Project::factory()->published()->create([
            'name' => 'Preview Featured Home Project',
            'is_featured' => true,
        ]);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', ['page' => $home, 'embed' => 1]));

        $response->assertOk()
            ->assertSee('Homepage preview body.')
            ->assertSee('Featured projects')
            ->assertSee('Preview Featured Home Project')
            ->assertSee('noindex, nofollow', false);

        $this->assertSame('no-store, private', $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }

    public function test_blocks_homepage_preview_uses_the_validated_snapshot_without_legacy_content(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $home = Page::factory()->create([
            'title' => 'Homepage Draft',
            'slug' => 'home',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        Project::factory()->published()->create([
            'name' => 'Preview Legacy Featured Home',
            'is_featured' => true,
        ]);

        $nonce = app(PagePreviewSnapshot::class)->store($home->id, [
            'title' => 'Homepage Draft',
            'slug' => 'home',
            'excerpt' => null,
            'content' => null,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => null,
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'blocks' => [
                [
                    'block_type' => 'cta',
                    'sort_order' => 0,
                    'schema_version' => 1,
                    'config' => [
                        'heading' => 'Snapshot Home CTA',
                        'description' => null,
                        'button_label' => 'Go',
                        'button_url' => '/contact',
                    ],
                    'label' => null,
                    'is_enabled' => true,
                ],
            ],
        ]);

        $this->actingAs($editor);

        $response = $this->get(route('admin.pages.preview', ['page' => $home, 'state' => $nonce, 'embed' => 1]));

        $response->assertOk()
            ->assertSee('Snapshot Home CTA')
            ->assertSee('page--home', false)
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('page__header', false)
            ->assertDontSee('Featured projects')
            ->assertDontSee('Preview Legacy Featured Home');

        $this->assertSame('no-store, private', $response->headers->get('Cache-Control'));
    }
}
