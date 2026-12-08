<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaUploadControllerTest extends TestCase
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

    public function test_upload_accepts_an_image_under_the_raised_limit(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $response = $this->actingAs($manager)->post(
            route('api.visual-editor.media.upload'),
            ['file' => UploadedFile::fake()->image('large.jpg', 100, 100)->size(20480)] // 20 MB
        );

        $response->assertCreated();
        $this->assertDatabaseCount('media', 1);
        $this->assertSame(Media::CATEGORY_IMAGE, Media::first()->category);
    }

    public function test_upload_rejects_an_image_over_the_raised_limit(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $response = $this->actingAs($manager)->post(
            route('api.visual-editor.media.upload'),
            ['file' => UploadedFile::fake()->image('huge.jpg', 100, 100)->size(61440)] // 60 MB
        );

        $response->assertUnprocessable();
        $this->assertDatabaseCount('media', 0);
    }
}
