<?php

namespace Tests\Feature\Console;

use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;
use Tests\TestCase;

class PruneTrashedMediaCommandTest extends TestCase
{
    use RefreshDatabase;

    private const FAILING_DISK = 'prune-failure';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');
        config()->set('media.trash_retention_days', 30);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('framework/testing/disks/'.self::FAILING_DISK));

        parent::tearDown();
    }

    private function storedImage(): Media
    {
        return app(MediaStorageService::class)->store(
            UploadedFile::fake()->image('trash-'.fake()->unique()->numberBetween(1, 999999).'.jpg', 400, 300),
            ['visibility' => Media::VISIBILITY_PUBLIC],
        );
    }

    private function trash(Media $media, int $daysAgo = 40): Media
    {
        // Written directly on purpose: model deletion requires the storage
        // service's one-shot authorization, which is not what this fixture is
        // testing.
        $media->forceFill(['deleted_at' => now()->subDays($daysAgo)])->save();

        return $media->refresh();
    }

    private function reference(Page|Project $owner, string $field, Media $media): void
    {
        app(MediaReferenceSynchronizer::class)->attach($owner, $field, [$media->getKey()]);
    }

    public function test_dry_run_reports_eligible_media_without_deleting_anything(): void
    {
        $media = $this->trash($this->storedImage());

        $this->artisan('media:prune-trashed')
            ->expectsOutputToContain('dry run')
            ->expectsOutputToContain('Eligible for permanent deletion: 1')
            ->expectsOutputToContain('no records or files were deleted')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
        Storage::disk($media->disk)->assertExists($media->variantPath('thumb'));
    }

    public function test_active_media_is_never_eligible_regardless_of_its_age(): void
    {
        $media = Media::factory()->public()->create([
            'created_at' => now()->subDays(400),
            'updated_at' => now()->subDays(400),
        ]);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Eligible for permanent deletion: 0')
            ->assertSuccessful();

        $this->assertNotSoftDeleted('media', ['id' => $media->getKey()]);
    }

    public function test_media_inside_the_retention_window_is_protected(): void
    {
        $media = $this->trash($this->storedImage(), daysAgo: 5);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Still inside the retention window: 1 record(s)')
            ->expectsOutputToContain('Eligible for permanent deletion: 0')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_old_unreferenced_trashed_media_is_purged_with_force(): void
    {
        $media = $this->trash($this->storedImage());
        $disk = $media->disk;
        $path = $media->path;
        $thumb = $media->variantPath('thumb');

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Permanently deleted: 1 record(s)')
            ->assertSuccessful();

        $this->assertDatabaseMissing('media', ['id' => $media->getKey()]);
        Storage::disk($disk)->assertMissing($path);
        Storage::disk($disk)->assertMissing($thumb);
    }

    public function test_media_referenced_by_an_active_project_is_protected(): void
    {
        $media = $this->trash($this->storedImage());
        $project = Project::factory()->create();

        $this->reference($project, Project::MEDIA_FIELD_GALLERY, $media);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Protected: 1')
            ->expectsOutputToContain('references from active content: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_media_referenced_by_a_soft_deleted_project_is_protected(): void
    {
        $media = $this->trash($this->storedImage());
        $project = Project::factory()->create();

        $this->reference($project, Project::MEDIA_FIELD_COVER, $media);
        $project->delete();

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('references from soft-deleted content: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_media_referenced_by_an_active_page_is_protected(): void
    {
        $media = $this->trash($this->storedImage());
        $page = Page::factory()->create();

        $this->reference($page, 'content', $media);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('references from active content: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_media_referenced_by_a_soft_deleted_page_is_protected(): void
    {
        $media = $this->trash($this->storedImage());
        $page = Page::factory()->create();

        $this->reference($page, 'content', $media);
        $page->delete();

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('references from soft-deleted content: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
    }

    public function test_media_shared_by_multiple_owners_is_protected(): void
    {
        $media = $this->trash($this->storedImage());
        $page = Page::factory()->create();
        $project = Project::factory()->create();

        $this->reference($page, 'content', $media);
        $this->reference($project, Project::MEDIA_FIELD_GALLERY, $media);
        $page->delete();

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Protected: 1')
            ->expectsOutputToContain('references from active content: 1')
            ->expectsOutputToContain('references from soft-deleted content: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_a_reference_to_a_missing_owner_still_protects_the_media(): void
    {
        $media = $this->trash($this->storedImage());
        $project = Project::factory()->create();

        $this->reference($project, Project::MEDIA_FIELD_GALLERY, $media);
        $project->forceDelete();

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('references from content that no longer exists: 1')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_missing_storage_files_are_reported_and_purged_safely(): void
    {
        $media = $this->trash($this->storedImage());

        Storage::disk($media->disk)->delete($media->path);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Missing original files: 1 record(s)')
            ->expectsOutputToContain('Permanently deleted: 1 record(s)')
            ->assertSuccessful();

        $this->assertDatabaseMissing('media', ['id' => $media->getKey()]);
    }

    public function test_a_storage_deletion_failure_keeps_the_database_record(): void
    {
        $this->registerFailingDeleteDisk();

        $media = Media::factory()->create(['disk' => self::FAILING_DISK]);
        Storage::disk(self::FAILING_DISK)->put($media->path, 'stored bytes');
        $this->trash($media);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Storage or other failures (record kept): 1')
            ->assertFailed();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk(self::FAILING_DISK)->assertExists($media->path);
    }

    public function test_force_is_required_for_permanent_deletion(): void
    {
        $media = $this->trash($this->storedImage());

        $this->artisan('media:prune-trashed')
            ->expectsOutputToContain('Re-run with --force')
            ->assertSuccessful();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    public function test_repeated_execution_is_safe(): void
    {
        $media = $this->trash($this->storedImage());

        $this->artisan('media:prune-trashed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('media', ['id' => $media->getKey()]);

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Eligible for permanent deletion: 0')
            ->assertSuccessful();
    }

    public function test_chunked_processing_handles_multiple_batches(): void
    {
        $media = collect(range(1, 5))
            ->map(fn (): Media => $this->trash($this->storedImage()));

        $this->artisan('media:prune-trashed', ['--force' => true, '--chunk' => 2])
            ->expectsOutputToContain('Scanned: 5 trashed record(s)')
            ->expectsOutputToContain('Permanently deleted: 5 record(s)')
            ->assertSuccessful();

        foreach ($media as $item) {
            $this->assertDatabaseMissing('media', ['id' => $item->getKey()]);
        }
    }

    public function test_pruning_is_disabled_when_the_retention_window_is_zero(): void
    {
        config()->set('media.trash_retention_days', 0);

        $media = $this->trash($this->storedImage());

        $this->artisan('media:prune-trashed', ['--force' => true])
            ->expectsOutputToContain('Permanent pruning is disabled')
            ->assertFailed();

        $this->assertSoftDeleted('media', ['id' => $media->getKey()]);
        Storage::disk($media->disk)->assertExists($media->path);
    }

    /**
     * Registers a disk whose adapter throws on delete(), so the "files are
     * removed before the record" ordering can be verified end to end.
     */
    private function registerFailingDeleteDisk(): void
    {
        $root = storage_path('framework/testing/disks/'.self::FAILING_DISK);

        File::ensureDirectoryExists($root);

        Storage::extend(self::FAILING_DISK, function ($app, array $config): FilesystemAdapter {
            $adapter = new class($config['root']) extends LocalFilesystemAdapter
            {
                public function delete(string $path): void
                {
                    throw new RuntimeException('Simulated storage failure for '.$path);
                }
            };

            $filesystem = new Filesystem($adapter);

            return new FilesystemAdapter($filesystem, $adapter, $config);
        });

        config()->set('filesystems.disks.'.self::FAILING_DISK, [
            'driver' => self::FAILING_DISK,
            'root' => $root,
            'throw' => true,
        ]);
    }
}
