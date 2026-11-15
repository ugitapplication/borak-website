<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Policies\MediaPolicy;
use App\Support\Media\MediaDeletionNotAuthorizedException;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaDeletionProtectionTest extends TestCase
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

    private function uploadImage(?User $actor = null): Media
    {
        $actor ??= User::factory()->create();

        return app(MediaStorageService::class)->store(
            UploadedFile::fake()->image('reference-safety.jpg', 400, 300),
            [],
            $actor,
        );
    }

    public function test_referenced_media_cannot_be_deleted_and_files_remain(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $media = $this->uploadImage($actor);
        $page = Page::factory()->create(['title' => 'Reference target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        try {
            app(MediaStorageService::class)->delete($media->fresh());
            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertNotEmpty($e->toArray());
            $this->assertStringContainsString('content', $e->getMessage());
        }

        // Files and record survive the blocked deletion.
        $this->assertTrue(Storage::disk($media->disk)->exists($media->path));
        $this->assertTrue(Storage::disk($media->disk)->exists($media->variantPath('thumb')));
        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);

        // The policy refuses deletion too — not just the service.
        $this->assertFalse(Gate::forUser($actor)->allows('delete', $media->fresh()));
    }

    public function test_direct_model_delete_and_force_delete_are_blocked_for_referenced_media(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $media = $this->uploadImage($actor);
        $page = Page::factory()->create(['title' => 'Reference target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        foreach (['delete', 'forceDelete'] as $method) {
            try {
                $media->fresh()->{$method}();
                $this->fail('Expected a MediaDeletionNotAuthorizedException for '.$method.'(), none was thrown.');
            } catch (MediaDeletionNotAuthorizedException) {
                // expected: direct model deletion is refused; only the locked
                // storage-service path may authorize a delete operation.
            }
        }

        // Record and files survive both attempts.
        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
        $this->assertTrue(Storage::disk($media->disk)->exists($media->path));
    }

    public function test_direct_model_delete_is_refused_even_when_unreferenced(): void
    {
        $media = $this->uploadImage();

        try {
            $media->delete();
            $this->fail('Expected a MediaDeletionNotAuthorizedException, none was thrown.');
        } catch (MediaDeletionNotAuthorizedException $e) {
            $this->assertStringContainsString('MediaStorageService::delete()', $e->getMessage());
        }

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
        $this->assertTrue(Storage::disk($media->disk)->exists($media->path));
        $this->assertTrue(Storage::disk($media->disk)->exists($media->variantPath('thumb')));
    }

    public function test_direct_model_force_delete_is_refused_even_when_unreferenced(): void
    {
        $media = $this->uploadImage();

        try {
            $media->forceDelete();
            $this->fail('Expected a MediaDeletionNotAuthorizedException, none was thrown.');
        } catch (MediaDeletionNotAuthorizedException) {
            // expected
        }

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
        $this->assertTrue(Storage::disk($media->disk)->exists($media->path));
    }

    public function test_deletion_authorization_is_scoped_to_the_locked_instance(): void
    {
        $first = $this->uploadImage();
        $second = $this->uploadImage();

        // The authorized service path still works end to end.
        app(MediaStorageService::class)->delete($first->fresh());
        $this->assertSoftDeleted('media', ['id' => $first->id]);

        // Authorization did not leak to another instance or any other call.
        $this->assertFalse($second->fresh()->deletionAuthorized);

        try {
            $second->fresh()->delete();
            $this->fail('Expected a MediaDeletionNotAuthorizedException, none was thrown.');
        } catch (MediaDeletionNotAuthorizedException) {
            // expected
        }

        $this->assertDatabaseHas('media', ['id' => $second->id, 'deleted_at' => null]);
        $this->assertTrue(Storage::disk($second->disk)->exists($second->path));
    }

    public function test_service_deletion_authorization_is_revoked_after_the_operation(): void
    {
        $media = $this->uploadImage();

        app(MediaStorageService::class)->delete($media->fresh());

        // The authorization window covered exactly one delete operation;
        // the flag is revoked immediately afterwards.
        $this->assertFalse($media->fresh()->deletionAuthorized);
    }

    public function test_multiple_references_block_deletion_and_are_all_listed(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $media = $this->uploadImage($actor);
        $pageA = Page::factory()->create(['title' => 'Alpha page']);
        $pageB = Page::factory()->create(['title' => 'Beta page']);

        $synchronizer = app(MediaReferenceSynchronizer::class);
        $synchronizer->attach($pageA, 'content', [$media->id]);
        $synchronizer->attach($pageB, 'content', [$media->id]);

        try {
            app(MediaStorageService::class)->delete($media->fresh());
            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertCount(2, $e->toArray());
            $this->assertStringContainsString('Alpha page', $e->getMessage());
            $this->assertStringContainsString('Beta page', $e->getMessage());
        }

        // Files and record survive the blocked deletion.
        $this->assertTrue(Storage::disk($media->disk)->exists($media->path));
        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);

        // Still blocked while one reference remains.
        $synchronizer->detach($pageA, 'content', [$media->id]);

        try {
            app(MediaStorageService::class)->delete($media->fresh());
            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertCount(1, $e->toArray());
        }

        // Deletable once every reference is gone.
        $synchronizer->detach($pageB, 'content', [$media->id]);
        app(MediaStorageService::class)->delete($media->fresh());
        $this->assertSoftDeleted('media', ['id' => $media->id]);
    }

    public function test_deletion_succeeds_once_references_are_removed(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $media = $this->uploadImage($actor);
        $page = Page::factory()->create();

        $synchronizer = app(MediaReferenceSynchronizer::class);
        $synchronizer->attach($page, 'content', [$media->id]);
        $synchronizer->detachAll($page);

        app(MediaStorageService::class)->delete($media->fresh());

        $this->assertFalse(Storage::disk($media->disk)->exists($media->path));
        $this->assertFalse(Storage::disk($media->disk)->exists($media->variantPath('thumb')));
        $this->assertSoftDeleted('media', ['id' => $media->id]);
    }

    public function test_orphaned_files_do_not_block_deletion(): void
    {
        $media = $this->uploadImage();

        // Simulate an out-of-band disk cleanup: storage drift must not
        // strand a media record that references nothing.
        Storage::disk($media->disk)->delete($media->path);
        Storage::disk($media->disk)->delete($media->variantPath('thumb'));
        Storage::disk($media->disk)->delete($media->variantPath('medium'));

        app(MediaStorageService::class)->delete($media->fresh());

        $this->assertSoftDeleted('media', ['id' => $media->id]);
    }

    public function test_force_deletion_is_not_permitted(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $media = $this->uploadImage($superAdmin);

        $policy = new MediaPolicy;

        $this->assertFalse($policy->forceDelete($superAdmin, $media));
    }
}
