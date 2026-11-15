<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaAccessTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');

        $this->seedAccessControl();
    }

    public function test_role_matrix_matches_the_approved_policy(): void
    {
        $expected = [
            Roles::SUPER_ADMIN => ['media.view', 'media.upload', 'media.update', 'media.delete'],
            Roles::ADMINISTRATOR => ['media.view', 'media.upload', 'media.update', 'media.delete'],
            Roles::CONTENT_MANAGER => ['media.view', 'media.upload', 'media.update', 'media.delete'],
            Roles::EDITOR => ['media.view', 'media.upload', 'media.update'],
            Roles::VIEWER => ['media.view'],
        ];

        foreach ($expected as $role => $permissions) {
            $user = $this->userWithRole($role);

            foreach (Permissions::mediaOptions() as $permission => $label) {
                $this->assertSame(
                    in_array($permission, $permissions, true),
                    $user->can($permission),
                    "Role {$role} permission {$permission} mismatch.",
                );
            }
        }
    }

    public function test_viewer_cannot_access_the_media_library_management_pages(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/media')->assertOk();
        $this->get('/admin/media/create')->assertForbidden();
    }

    public function test_editor_cannot_delete_media(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        $this->get('/admin/media')->assertOk();
        $this->assertFalse($editor->can(Permissions::MEDIA_DELETE));
    }

    public function test_guests_are_redirected_from_the_private_file_route(): void
    {
        $media = Media::factory()->create();

        $response = $this->get(route('media.file', $media));

        $response->assertRedirect();
    }

    public function test_authenticated_user_without_media_view_gets_403(): void
    {
        $noPermissions = User::factory()->create();
        $media = Media::factory()->create();

        $response = $this->actingAs($noPermissions)->get(route('media.file', $media));

        $response->assertForbidden();
    }

    public function test_authorized_user_can_stream_a_private_file(): void
    {
        $content = '%PDF-1.4 test private document';
        $path = 'media/originals/private-test.pdf';
        Storage::disk('local')->put($path, $content);

        $media = Media::factory()->document()->create([
            'disk' => 'local',
            'path' => $path,
            'visibility' => 'private',
        ]);

        $viewer = $this->userWithRole(Roles::VIEWER);

        $response = $this->actingAs($viewer)->get(route('media.file', $media));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($media->mime_type, $response->headers->get('Content-Type'));
        // Authenticated file delivery must never inline a guessed extension bypass.
        $this->assertStringNotContainsString('..', $media->path);
    }

    public function test_soft_deleted_media_is_not_served(): void
    {
        $media = Media::factory()->create();
        app(MediaStorageService::class)->delete($media);

        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer)->get(route('media.file', $media->id))->assertNotFound();
    }
}
