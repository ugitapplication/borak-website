<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaStorageServiceTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');
    }

    private function service(): MediaStorageService
    {
        return app(MediaStorageService::class);
    }

    /**
     * @param  callable(): void  $callback
     */
    private function assertValidationFails(callable $callback): void
    {
        try {
            $callback();
        } catch (MediaValidationException) {
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected a MediaValidationException, none was thrown.');
    }

    public function test_jpeg_upload_stores_original_metadata_and_variants(): void
    {
        $actor = User::factory()->create();
        $file = UploadedFile::fake()->image('photo.jpg', 800, 600);

        $media = $this->service()->store($file, ['title' => 'Hero shot'], $actor);

        $this->assertSame('local', $media->disk);
        $this->assertSame(Media::CATEGORY_IMAGE, $media->category);
        $this->assertSame(Media::VISIBILITY_PRIVATE, $media->visibility);
        $this->assertSame('jpg', $media->extension);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        $this->assertSame(64, strlen($media->checksum));
        $this->assertSame($actor->getKey(), $media->uploaded_by);
        $this->assertSame('Hero shot', $media->title);

        $this->assertTrue(Storage::disk('local')->exists($media->path));
        $this->assertTrue(Storage::disk('local')->exists($media->variantPath('thumb')));
        $this->assertTrue(Storage::disk('local')->exists($media->variantPath('medium')));

        // The original file must never be modified by variant generation.
        $this->assertSame(hash_file('sha256', $file->getRealPath()), $media->checksum);
    }

    public function test_public_media_is_stored_on_the_public_disk_and_resolves_public_urls(): void
    {
        $file = UploadedFile::fake()->image('hero.png', 400, 300);

        $media = $this->service()->store($file, ['visibility' => 'public']);

        $this->assertSame('public', $media->disk);
        $this->assertTrue(Storage::disk('public')->exists($media->path));
        $this->assertSame(
            Storage::disk('public')->url($media->path),
            app(MediaUrlResolver::class)->url($media),
        );
        $this->assertStringContainsString('/storage/', app(MediaUrlResolver::class)->url($media, 'medium'));
    }

    public function test_private_media_url_never_leaks_a_disk_path(): void
    {
        $file = UploadedFile::fake()->image('contract.png', 400, 300);

        $media = $this->service()->store($file, ['visibility' => 'private']);

        $url = app(MediaUrlResolver::class)->url($media);

        $this->assertStringNotContainsString($media->path, $url);
        $this->assertStringNotContainsString('/storage/', $url);
        $this->assertStringContainsString('/media/', $url);
    }

    public function test_svg_upload_is_rejected_and_nothing_is_stored(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        $this->assertValidationFails(fn () => $this->service()->store($file));

        $this->assertDatabaseCount('media', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_executable_content_with_an_image_extension_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'backdoor.jpg',
            "<?php echo 'not an image'; ?>",
        );

        $this->assertValidationFails(fn () => $this->service()->store($file));
        $this->assertDatabaseCount('media', 0);
    }

    public function test_corrupt_image_is_rejected_and_rolled_back(): void
    {
        // JPEG magic bytes but an undecodable body: passes finfo, fails GD.
        $file = UploadedFile::fake()->createWithContent(
            'broken.jpg',
            "\xFF\xD8\xFF\xE0" . str_repeat('A', 512),
        );

        $this->assertValidationFails(fn () => $this->service()->store($file));

        $this->assertDatabaseCount('media', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_oversized_file_is_rejected_before_processing(): void
    {
        $file = UploadedFile::fake()->image('huge.jpg', 100, 100)->size(10241); // 10 MB + 1 KB

        $this->assertValidationFails(fn () => $this->service()->store($file));
        $this->assertDatabaseCount('media', 0);
    }

    public function test_pixel_limit_rejects_decompression_bombs(): void
    {
        config()->set('media.max_dimensions.pixels', 1000);

        $file = UploadedFile::fake()->image('bomb.jpg', 100, 40); // 4000 px > 1000

        $this->assertValidationFails(fn () => $this->service()->store($file));
        $this->assertDatabaseCount('media', 0);
    }

    public function test_pdf_is_accepted_and_generates_no_variants(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'brochure.pdf',
            "%PDF-1.4\n%fake-body\n%%EOF",
        );

        $media = $this->service()->store($file);

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertNull($media->width);
        $this->assertNull($media->height);
        $this->assertFalse(Storage::disk('local')->exists($media->variantPath('thumb')));
        $this->assertFalse(Storage::disk('local')->exists($media->variantPath('medium')));
    }

    public function test_gif_keeps_original_and_generates_a_static_png_variant(): void
    {
        $file = UploadedFile::fake()->image('animation.gif', 120, 90);
        $originalBytes = file_get_contents($file->getRealPath());

        $media = $this->service()->store($file);

        $this->assertSame('gif', $media->extension);
        $this->assertSame('png', $media->variantExtension());
        $this->assertTrue(Storage::disk('local')->exists($media->variantPath('thumb')));

        // Original GIF bytes must be preserved untouched.
        $this->assertSame($originalBytes, Storage::disk('local')->get($media->path));
    }

    public function test_replace_preserves_media_identity_and_cleans_old_files(): void
    {
        $actor = User::factory()->create();
        $file = UploadedFile::fake()->image('old.jpg', 400, 300);
        $media = $this->service()->store($file, ['title' => 'Keep me'], $actor);
        $oldPath = $media->path;
        $oldUuid = $media->uuid;
        $oldVariant = $media->variantPath('thumb');

        $replacement = UploadedFile::fake()->image('new.jpg', 500, 400);
        $updated = $this->service()->replace($media->fresh(), $replacement, $actor);

        $this->assertSame($media->id, $updated->id);
        $this->assertSame('Keep me', $updated->title);
        $this->assertNotSame($oldUuid, $updated->uuid);
        $this->assertSame(500, $updated->width);

        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertFalse(Storage::disk('local')->exists($oldVariant));
        $this->assertTrue(Storage::disk('local')->exists($updated->path));
        $this->assertTrue(Storage::disk('local')->exists($updated->variantPath('thumb')));
    }

    public function test_cross_category_replacement_is_rejected(): void
    {
        $pdf = UploadedFile::fake()->createWithContent(
            'document.pdf',
            "%PDF-1.4\n%fake\n%%EOF",
        );

        $media = $this->service()->store($pdf);

        $image = UploadedFile::fake()->image('image.jpg', 100, 100);

        $this->assertValidationFails(fn () => $this->service()->replace($media->fresh(), $image));

        // Original PDF untouched.
        $this->assertTrue(Storage::disk('local')->exists($media->path));
    }

    public function test_visibility_change_moves_original_and_variants_between_disks(): void
    {
        $file = UploadedFile::fake()->image('move.jpg', 400, 300);

        $media = $this->service()->store($file, ['visibility' => 'private']);

        $this->assertTrue(Storage::disk('local')->exists($media->path));
        $this->assertFalse(Storage::disk('public')->exists($media->path));

        $updated = $this->service()->setVisibility($media->fresh(), 'public');

        $this->assertSame('public', $updated->disk);
        $this->assertSame('public', $updated->visibility);
        $this->assertFalse(Storage::disk('local')->exists($updated->path));
        $this->assertTrue(Storage::disk('public')->exists($updated->path));
        $this->assertTrue(Storage::disk('public')->exists($updated->variantPath('thumb')));

        // And back again.
        $reverted = $this->service()->setVisibility($updated->fresh(), 'private');

        $this->assertSame('local', $reverted->disk);
        $this->assertTrue(Storage::disk('local')->exists($reverted->path));
        $this->assertFalse(Storage::disk('public')->exists($reverted->path));
    }
}
