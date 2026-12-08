<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaUrlResolver;
use App\Support\Media\MediaValidationException;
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

    public function test_upload_records_whether_the_image_uses_transparency(): void
    {
        // A photograph (opaque JPEG, opaque PNG) is not transparent.
        $jpeg = $this->service()->store(UploadedFile::fake()->image('photo.jpg', 120, 80));
        $this->assertFalse($jpeg->has_alpha);

        $png = $this->service()->store(UploadedFile::fake()->image('photo.png', 120, 80));
        $this->assertFalse($png->has_alpha);

        // A logo on a transparent canvas is.
        $transparentPng = $this->gdUpload('logo.png', function ($image): void {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
            imagefilledrectangle($image, 0, 0, 119, 79, $clear);
            $ink = imagecolorallocatealpha($image, 15, 41, 143, 0);
            imagefilledellipse($image, 60, 40, 60, 30, $ink);
        }, 'image/png', 'imagepng');

        $logo = $this->service()->store($transparentPng);
        $this->assertTrue($logo->has_alpha);

        // So is a GIF with a transparent colour — the classic logo file.
        $transparentGif = $this->gdUpload('logo.gif', function ($image): void {
            $clear = imagecolorallocate($image, 200, 200, 220);
            imagecolortransparent($image, $clear);
            imagefilledrectangle($image, 0, 0, 119, 79, $clear);
            $ink = imagecolorallocate($image, 15, 41, 143);
            imagefilledellipse($image, 60, 40, 60, 30, $ink);
        }, 'image/gif', 'imagegif');

        $gif = $this->service()->store($transparentGif);
        $this->assertTrue($gif->has_alpha);
    }

    /**
     * Build an UploadedFile from a GD-drawn canvas, for the image
     * contents the fake factory cannot produce (real transparency).
     *
     * @param  callable(\GdImage): void  $draw
     */
    private function gdUpload(string $name, callable $draw, string $mime, string $encoder): UploadedFile
    {
        $image = imagecreatetruecolor(120, 80);
        $draw($image);

        $path = sys_get_temp_dir().'/'.uniqid('media-alpha-', true).'-'.$name;
        $encoder($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, $name, $mime, null, true);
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
            "\xFF\xD8\xFF\xE0".str_repeat('A', 512),
        );

        $this->assertValidationFails(fn () => $this->service()->store($file));

        $this->assertDatabaseCount('media', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_oversized_file_is_rejected_before_processing(): void
    {
        config()->set('media.max_file_size', 50 * 1024 * 1024);

        $file = UploadedFile::fake()->image('huge.jpg', 100, 100)->size(51201); // 50 MB + 1 KB

        $this->assertValidationFails(fn () => $this->service()->store($file));
        $this->assertDatabaseCount('media', 0);
    }

    public function test_file_under_the_raised_limit_is_accepted(): void
    {
        config()->set('media.max_file_size', 50 * 1024 * 1024);

        $file = UploadedFile::fake()->image('large.jpg', 100, 100)->size(20480); // 20 MB

        $media = $this->service()->store($file);

        $this->assertSame('jpg', $media->extension);
        $this->assertDatabaseCount('media', 1);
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
        $media = $this->service()->store($file, ['title' => 'Keep me', 'alt_text' => 'Kept alt'], $actor);
        $oldPath = $media->path;
        $oldUuid = $media->uuid;
        $oldVariant = $media->variantPath('thumb');

        $replacement = UploadedFile::fake()->image('new.jpg', 500, 400);
        $updated = $this->service()->replace($media->fresh(), $replacement, $actor);

        $this->assertSame($media->id, $updated->id);
        $this->assertSame('Keep me', $updated->title);
        $this->assertSame('Kept alt', $updated->alt_text);
        $this->assertSame($oldUuid, $updated->uuid);
        $this->assertSame(500, $updated->width);

        // Canonical uuid paths are reused (uuid preserved, same extension);
        // the new bytes and variants are in place and no stale backups remain.
        $this->assertSame($oldPath, $updated->path);
        $this->assertSame($oldVariant, $updated->variantPath('thumb'));
        $this->assertTrue(Storage::disk('local')->exists($updated->path));
        $this->assertTrue(Storage::disk('local')->exists($updated->variantPath('thumb')));

        foreach (Storage::disk('local')->allFiles() as $stored) {
            $this->assertStringNotContainsString('.backup-', $stored);
        }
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

    /*
     * Phase D: lifecycle protection for referenced media.
     */

    public function test_visibility_change_is_blocked_for_referenced_media_public_to_private(): void
    {
        $media = $this->uploadPublicImage();
        $page = Page::factory()->create(['title' => 'Visibility target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        $originalDisk = $media->disk;
        $originalPath = $media->path;

        try {
            $this->service()->setVisibility($media->fresh(), Media::VISIBILITY_PRIVATE);

            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertNotEmpty($e->toArray());
            $this->assertStringContainsString('content', $e->getMessage());
        }

        // Database, disk and paths are unchanged after the blocked change.
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->fresh()->visibility);
        $this->assertSame($originalDisk, $media->fresh()->disk);
        $this->assertTrue(Storage::disk($originalDisk)->exists($originalPath));
        $this->assertTrue(Storage::disk($originalDisk)->exists($media->variantPath('thumb')));
    }

    public function test_visibility_change_is_blocked_for_referenced_media_private_to_public(): void
    {
        $media = $this->uploadImage();
        $page = Page::factory()->create(['title' => 'Visibility target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        $originalDisk = $media->disk;
        $originalPath = $media->path;

        try {
            $this->service()->setVisibility($media->fresh(), Media::VISIBILITY_PUBLIC);

            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertNotEmpty($e->toArray());
        }

        $this->assertSame(Media::VISIBILITY_PRIVATE, $media->fresh()->visibility);
        $this->assertSame($originalDisk, $media->fresh()->disk);
        $this->assertTrue(Storage::disk($originalDisk)->exists($originalPath));
    }

    public function test_visibility_change_is_blocked_for_multiple_references(): void
    {
        $media = $this->uploadPublicImage();
        $pageA = Page::factory()->create(['title' => 'Alpha page']);
        $pageB = Page::factory()->create(['title' => 'Beta page']);

        $synchronizer = app(MediaReferenceSynchronizer::class);
        $synchronizer->attach($pageA, 'content', [$media->id]);
        $synchronizer->attach($pageB, 'content', [$media->id]);

        $originalDisk = $media->disk;
        $originalPath = $media->path;

        try {
            $this->service()->setVisibility($media->fresh(), Media::VISIBILITY_PRIVATE);

            $this->fail('Expected a MediaInUseException, none was thrown.');
        } catch (MediaInUseException $e) {
            $this->assertCount(2, $e->toArray());
        }

        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->fresh()->visibility);
        $this->assertSame($originalDisk, $media->fresh()->disk);
        $this->assertTrue(Storage::disk($originalDisk)->exists($originalPath));
    }

    public function test_visibility_change_succeeds_for_unreferenced_media(): void
    {
        $media = $this->uploadImage();

        $updated = $this->service()->setVisibility($media->fresh(), Media::VISIBILITY_PUBLIC);

        $this->assertSame(Media::VISIBILITY_PUBLIC, $updated->visibility);
        $this->assertSame('public', $updated->disk);
        $this->assertTrue(Storage::disk('public')->exists($updated->path));
    }

    public function test_replacing_referenced_media_preserves_id_and_references(): void
    {
        $media = $this->uploadPublicImage();
        $page = Page::factory()->create(['title' => 'Replacement target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        $originalId = $media->id;

        $replacement = UploadedFile::fake()->image('replacement.jpg', 500, 400);
        $updated = $this->service()->replace($media->fresh(), $replacement);

        $this->assertSame($originalId, $updated->id);
        $this->assertSame($media->uuid, $updated->uuid);
        $this->assertSame('image/jpeg', $updated->mime_type);

        // References remain attached to the same media ID.
        $this->assertDatabaseHas('media_references', [
            'media_id' => $originalId,
            'referenceable_type' => $page->getMorphClass(),
            'referenceable_id' => $page->getKey(),
            'reference_field' => 'content',
        ]);

        // New file and variants resolve correctly.
        $this->assertTrue(Storage::disk($updated->disk)->exists($updated->path));
        $this->assertTrue(Storage::disk($updated->disk)->exists($updated->variantPath('thumb')));
    }

    public function test_failed_replacement_preserves_old_file_and_references(): void
    {
        $media = $this->uploadPublicImage();
        $page = Page::factory()->create(['title' => 'Replacement failure target']);

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        $originalPath = $media->path;
        $originalDisk = $media->disk;

        // Cross-category replacement is rejected before any file is written.
        $pdf = UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n%fake\n%%EOF");

        $this->assertValidationFails(fn () => $this->service()->replace($media->fresh(), $pdf));

        $this->assertTrue(Storage::disk($originalDisk)->exists($originalPath));
        $this->assertDatabaseHas('media_references', ['media_id' => $media->id]);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    private function uploadImage(): Media
    {
        $actor = User::factory()->create();

        return $this->service()->store(
            UploadedFile::fake()->image('phase-d.jpg', 400, 300),
            [],
            $actor,
        );
    }

    private function uploadPublicImage(): Media
    {
        $actor = User::factory()->create();

        return $this->service()->store(
            UploadedFile::fake()->image('phase-d-public.jpg', 400, 300),
            ['visibility' => Media::VISIBILITY_PUBLIC],
            $actor,
        );
    }
}
