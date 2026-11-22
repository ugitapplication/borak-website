<?php

namespace Tests\Feature\VisualEditor;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 3: visual editor API — revisions list/restore, signed preview,
 * preview-link issuance, entity search, and the Filament builder page.
 */
class Phase3EditorApiTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    private function blocksPage(string $slug): Page
    {
        return Page::factory()->create([
            'title' => 'Test Page',
            'slug' => $slug,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);
    }

    private function ctaBlock(string $uuid, string $heading): array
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

    private function saveDraft(User $actor, Page $page, array $blocks): void
    {
        $this->actingAs($actor);

        $this->postJson(route('api.visual-editor.save', $page), ['blocks' => array_values($blocks)])
            ->assertOk();
    }

    /* ========== Revisions list ========== */

    public function test_revisions_requires_authentication(): void
    {
        $page = $this->blocksPage('revisions-guest');

        $this->get(route('api.visual-editor.revisions', $page))
            ->assertRedirect();
    }

    public function test_revisions_lists_newest_first(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage('revisions-list');

        $this->saveDraft($editor, $page, [$this->ctaBlock('blk-one', 'Version one')]);
        $this->saveDraft($editor, $page, [$this->ctaBlock('blk-two', 'Version two')]);

        $response = $this->actingAs($editor)
            ->getJson(route('api.visual-editor.revisions', $page))
            ->assertOk();

        $revisions = $response->json('revisions');

        $this->assertCount(2, $revisions);
        $this->assertGreaterThan($revisions[1]['revision_number'], $revisions[0]['revision_number']);
        $this->assertSame($editor->name, $revisions[0]['author_name']);
    }

    /* ========== Restore ========== */

    public function test_viewer_cannot_restore(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = $this->blocksPage('restore-viewer');

        $this->saveDraft($editor, $page, [$this->ctaBlock('blk-one', 'Version one')]);

        $revisionId = ContentRevision::query()->firstOrFail()->getKey();

        $this->actingAs($viewer)
            ->postJson(route('api.visual-editor.restore', $page), ['revision_id' => $revisionId])
            ->assertForbidden();
    }

    public function test_content_manager_can_restore_an_earlier_revision(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage('restore-manager');

        $this->saveDraft($editor, $page, [$this->ctaBlock('blk-one', 'Version one')]);
        $firstRevisionId = ContentRevision::query()->orderBy('revision_number')->firstOrFail()->getKey();

        $this->saveDraft($editor, $page, [$this->ctaBlock('blk-two', 'Version two')]);

        $this->actingAs($manager)
            ->postJson(route('api.visual-editor.restore', $page), ['revision_id' => $firstRevisionId])
            ->assertOk()
            ->assertJsonStructure(['revision_id', 'content_version', 'etag']);

        $restored = $page->fresh()->blocks()->firstOrFail();

        $this->assertSame('Version one', $restored->config['heading']);

        $this->assertTrue(
            ContentRevision::query()
                ->where('revisionable_type', $page->getMorphClass())
                ->where('revisionable_id', $page->getKey())
                ->where('origin', ContentRevision::ORIGIN_RESTORE)
                ->exists(),
            'Restore must append a restore revision to the audit trail.',
        );
    }

    public function test_restore_rejects_a_revision_from_another_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage('restore-other-page');
        $other = $this->blocksPage('restore-other-page-source');

        $this->saveDraft($editor, $other, [$this->ctaBlock('blk-one', 'Version one')]);

        $foreignRevisionId = ContentRevision::query()->firstOrFail()->getKey();

        $this->actingAs($manager)
            ->postJson(route('api.visual-editor.restore', $page), ['revision_id' => $foreignRevisionId])
            ->assertNotFound();
    }

    /* ========== Signed preview ========== */

    public function test_signed_preview_rejects_an_unsigned_url(): void
    {
        $page = $this->blocksPage('signed-preview-unsigned');

        $this->get(route('pages.preview.signed', $page))->assertForbidden();
    }

    public function test_signed_preview_rejects_guests(): void
    {
        $page = $this->blocksPage('signed-preview-guest');

        $url = URL::temporarySignedRoute(
            'pages.preview.signed',
            now()->addMinutes(30),
            ['page' => $page->getKey()],
        );

        $this->get($url)->assertRedirect();
    }

    public function test_signed_preview_works_for_an_authenticated_user(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage('signed-preview-ok');

        $url = URL::temporarySignedRoute(
            'pages.preview.signed',
            now()->addMinutes(30),
            ['page' => $page->getKey()],
        );

        $this->actingAs($manager)->get($url)->assertOk();
    }

    public function test_preview_link_returns_a_signed_url(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage('preview-link');

        $response = $this->actingAs($editor)
            ->getJson(route('api.visual-editor.preview-link', $page))
            ->assertOk();

        $this->assertStringContainsString('signature=', (string) $response->json('preview_url'));
        $this->assertNotEmpty($response->json('expires_at'));
    }

    /* ========== Entities ========== */

    public function test_entities_requires_a_valid_type(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor)
            ->getJson(route('api.visual-editor.entities'))
            ->assertUnprocessable();

        $this->actingAs($editor)
            ->getJson(route('api.visual-editor.entities', ['type' => 'unknown']))
            ->assertUnprocessable();
    }

    public function test_entities_returns_published_projects_only(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $published = Project::factory()->published()->create(['name' => 'Borak Park Valley']);
        Project::factory()->create(['name' => 'Park Hidden Draft']);

        $response = $this->actingAs($editor)
            ->getJson(route('api.visual-editor.entities', ['type' => 'project', 'q' => 'Park']))
            ->assertOk();

        $labels = collect($response->json('data'))->pluck('label')->all();

        $this->assertContains($published->name, $labels);
        $this->assertNotContains('Park Hidden Draft', $labels);
    }

    public function test_entities_returns_published_people(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $person = Person::factory()->published()->create(['name' => 'Ayesha Rahman']);

        $response = $this->actingAs($editor)
            ->getJson(route('api.visual-editor.entities', ['type' => 'person', 'q' => 'Ayesha']))
            ->assertOk();

        $this->assertContains($person->name, collect($response->json('data'))->pluck('label')->all());
    }

    /* ========== Filament builder page ========== */

    public function test_builder_page_requires_page_edit_permission(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = $this->blocksPage('builder-permission');

        $this->actingAs($viewer)
            ->get(PageResource::getUrl('visual-editor', ['record' => $page]))
            ->assertForbidden();
    }

    public function test_builder_page_loads_for_an_editor(): void
    {
        $this->withoutVite();

        $editor = $this->userWithRole(Roles::EDITOR);
        $page = $this->blocksPage('builder-loads');

        $this->actingAs($editor)
            ->get(PageResource::getUrl('visual-editor', ['record' => $page]))
            ->assertOk()
            ->assertSee('visual-editor-root', false);
    }
}
