<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Upload and URL-import endpoints behind the admin image picker.
 *
 * Both create public images through the central MediaStorageService, so
 * the picker can insert a freshly added image exactly like a listed one.
 */
class MediaPickerUploadTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');
        config()->set('media.max_file_size', 50 * 1024 * 1024);

        $this->seedAccessControl();
    }

    public function test_editor_can_upload_an_image(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        $response = $this->postJson(route('media.upload'), [
            'file' => UploadedFile::fake()->image('hero.jpg', 800, 600),
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['media' => ['id', 'uuid', 'original_name', 'mime_type', 'size', 'width', 'height', 'url']]);

        $media = Media::query()->whereKey($response->json('media.id'))->firstOrFail();

        $this->assertSame(Media::CATEGORY_IMAGE, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame('public', $media->disk);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        $this->assertTrue(Storage::disk('public')->exists($media->path));
        $this->assertSame($editor->getKey(), $media->uploaded_by);

        // The picker uses url directly as an <img> src: it must be a
        // resolvable /storage/... URL, never the raw storage path.
        $this->assertStringStartsWith('/storage/', (string) $response->json('media.url'));
    }

    public function test_upload_accepts_an_image_under_the_raised_limit(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->post(route('media.upload'), [
            'file' => UploadedFile::fake()->image('large.jpg', 100, 100)->size(20480), // 20 MB
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(Media::CATEGORY_IMAGE, Media::first()->category);
    }

    public function test_upload_rejects_an_image_over_the_raised_limit(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->post(route('media.upload'), [
            'file' => UploadedFile::fake()->image('huge.jpg', 100, 100)->size(61440), // 60 MB
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertSame(0, Media::query()->count());
    }

    public function test_upload_rejects_a_non_image_file(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.upload'), [
            'file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertStatus(422);

        $this->assertSame(0, Media::query()->count());
    }

    public function test_upload_accepts_a_pdf_when_accept_files_is_requested(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $response = $this->postJson(route('media.upload').'?accept=files', [
            'file' => UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n%fake\n%%EOF"),
        ]);

        $response->assertStatus(201);

        $media = Media::query()->whereKey($response->json('media.id'))->firstOrFail();

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame('application/pdf', $media->mime_type);
        $this->assertStringStartsWith('/storage/', (string) $response->json('media.url'));
    }

    public function test_upload_still_rejects_a_pdf_without_accept_files(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.upload'), [
            'file' => UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n%fake\n%%EOF"),
        ])->assertStatus(422);

        $this->assertSame(0, Media::query()->count());
    }

    public function test_upload_requires_a_file(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.upload'), [])
            ->assertStatus(422);
    }

    public function test_upload_as_guest_is_unauthorized(): void
    {
        $this->postJson(route('media.upload'), [
            'file' => UploadedFile::fake()->image('hero.jpg', 100, 100),
        ])->assertStatus(401);
    }

    public function test_viewer_cannot_upload(): void
    {
        $this->actingAs($this->userWithRole(Roles::VIEWER));

        $this->postJson(route('media.upload'), [
            'file' => UploadedFile::fake()->image('hero.jpg', 100, 100),
        ])->assertStatus(403);
    }

    public function test_from_url_rejects_a_non_url_string(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.from-url'), [
            'url' => 'not a url',
        ])->assertStatus(422);
    }

    public function test_from_url_rejects_a_non_http_scheme(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.from-url'), [
            'url' => 'ftp://example.com/photo.jpg',
        ])->assertStatus(422);
    }

    public function test_from_url_rejects_a_private_ip_host(): void
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.from-url'), [
            'url' => 'http://127.0.0.1/photo.jpg',
        ])->assertStatus(422);
    }

    public function test_from_url_imports_an_image(): void
    {
        $fakeImage = UploadedFile::fake()->image('photo.jpg', 120, 80);
        $bytes = (string) file_get_contents((string) $fakeImage->getRealPath());

        Http::fake([
            'https://images.example.com/*' => Http::response($bytes, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $response = $this->postJson(route('media.from-url'), [
            'url' => 'https://images.example.com/photo.jpg',
            'alt_text' => 'A photo',
        ]);

        $response->assertStatus(201);

        $media = Media::query()->whereKey($response->json('media.id'))->firstOrFail();

        $this->assertSame(Media::CATEGORY_IMAGE, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame(120, $media->width);
        $this->assertSame(80, $media->height);
        $this->assertSame('A photo', $media->alt_text);
        $this->assertTrue(Storage::disk('public')->exists($media->path));
    }

    public function test_from_url_rejects_non_image_content(): void
    {
        Http::fake([
            '*' => Http::response('<html>not an image</html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $this->actingAs($this->userWithRole(Roles::EDITOR));

        $this->postJson(route('media.from-url'), [
            'url' => 'https://example.com/page.html',
        ])->assertStatus(422);

        $this->assertSame(0, Media::query()->count());
    }

    public function test_from_url_requires_authentication(): void
    {
        $this->postJson(route('media.from-url'), [
            'url' => 'https://example.com/photo.jpg',
        ])->assertStatus(401);
    }
}
