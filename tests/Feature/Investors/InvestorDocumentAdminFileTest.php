<?php

namespace Tests\Feature\Investors;

use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * An editor checking their own unpublished PDF must not get the
 * public route's 404: the admin list and infolist link to
 * permission-checked admin routes instead. The public routes keep
 * their published check — a draft stays invisible to visitors.
 */
class InvestorDocumentAdminFileTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seedAccessControl();
    }

    public function test_editor_with_view_permission_can_download_a_draft(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $response = $this->get($document->adminDownloadUrl())->assertOk();

        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('Content-Disposition'),
        );
    }

    public function test_editor_with_view_permission_can_preview_a_draft_inline(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $response = $this->get($document->adminPreviewUrl())->assertOk();

        $this->assertStringContainsString(
            'inline',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('Content-Type'),
        );
    }

    public function test_guest_is_redirected_to_the_admin_login_on_admin_routes(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->get($document->adminDownloadUrl())
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->get($document->adminPreviewUrl())
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_user_without_view_permission_is_forbidden_on_admin_routes(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->actingAs(User::factory()->create());

        $this->get($document->adminDownloadUrl())->assertForbidden();
        $this->get($document->adminPreviewUrl())->assertForbidden();
    }

    public function test_public_routes_still_404_for_the_same_draft(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->get($document->downloadUrl())->assertNotFound();
        $this->get($document->previewUrl())->assertNotFound();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get($document->downloadUrl())->assertNotFound();
        $this->get($document->previewUrl())->assertNotFound();
    }

    public function test_admin_download_serves_a_private_file_to_an_editor(): void
    {
        $document = $this->documentWithFile(['publication_status' => 'draft'], false);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get($document->adminDownloadUrl())->assertOk();
        $this->get($document->adminPreviewUrl())->assertOk();
    }

    public function test_admin_download_returns_404_when_no_file_is_attached(): void
    {
        $document = InvestorDocument::factory()->draft()->create([
            'media_id' => null,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get($document->adminDownloadUrl())->assertNotFound();
        $this->get($document->adminPreviewUrl())->assertNotFound();
    }

    public function test_admin_preview_returns_404_when_the_file_is_missing_from_storage(): void
    {
        $media = Media::factory()->document()->state(['visibility' => Media::VISIBILITY_PUBLIC])->create();

        $document = InvestorDocument::factory()->draft()->create([
            'media_id' => $media->getKey(),
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        // The media row exists, but no file was stored on the disk.
        $this->get($document->adminDownloadUrl())->assertNotFound();
        $this->get($document->adminPreviewUrl())->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function documentWithFile(array $overrides = [], bool $publicFile = true): InvestorDocument
    {
        $media = Media::factory()->document()->state([
            'visibility' => $publicFile ? Media::VISIBILITY_PUBLIC : Media::VISIBILITY_PRIVATE,
        ])->create();

        Storage::disk('local')->put($media->path, 'fake pdf content');

        return InvestorDocument::factory()->create(array_merge([
            'media_id' => $media->getKey(),
        ], $overrides));
    }
}
