<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Public media URLs are root-relative while the disk points at the
 * application origin, and stay absolute when the disk is explicitly
 * configured with an external (CDN) origin.
 */
class MediaUrlResolverTest extends TestCase
{
    use RefreshDatabase;

    private function resolver(): MediaUrlResolver
    {
        return app(MediaUrlResolver::class);
    }

    /**
     * @param  array<string, string>  $config
     */
    private function fakePublicDisk(array $config = []): void
    {
        Storage::fake('public', $config);
    }

    private function publicMedia(): Media
    {
        return Media::factory()->public()->create();
    }

    public function test_same_origin_disk_url_resolves_root_relative(): void
    {
        $this->fakePublicDisk(['url' => config('app.url').'/storage']);

        $media = $this->publicMedia();

        $url = $this->resolver()->url($media);

        $this->assertSame('/storage/'.$media->path, $url);
        $this->assertStringStartsWith('/', $url);
        $this->assertStringNotContainsString('://', $url);
    }

    public function test_same_origin_disk_resolves_variants_root_relative(): void
    {
        $this->fakePublicDisk(['url' => config('app.url').'/storage']);

        $media = $this->publicMedia();

        $expected = '/storage/'.$media->variantPath('medium');

        $this->assertSame($expected, $this->resolver()->url($media, 'medium'));
        $this->assertStringContainsString('/storage/media/variants/medium/', $expected);
    }

    public function test_unconfigured_disk_url_stays_root_relative(): void
    {
        $this->fakePublicDisk();

        $media = $this->publicMedia();

        $this->assertSame('/storage/'.$media->path, $this->resolver()->url($media));
    }

    public function test_external_cdn_disk_url_stays_absolute(): void
    {
        $this->fakePublicDisk(['url' => 'https://cdn.example.test/assets']);

        $media = $this->publicMedia();

        $this->assertSame(
            'https://cdn.example.test/assets/'.$media->path,
            $this->resolver()->url($media),
        );
        $this->assertSame(
            'https://cdn.example.test/assets/'.$media->variantPath('thumb'),
            $this->resolver()->url($media, 'thumb'),
        );
    }

    public function test_protocol_relative_external_disk_url_stays_absolute(): void
    {
        $this->fakePublicDisk(['url' => '//cdn.example.test/assets']);

        $media = $this->publicMedia();

        $this->assertStringStartsWith('//cdn.example.test/assets/', $this->resolver()->url($media));
    }

    public function test_different_origin_is_treated_as_external(): void
    {
        $this->fakePublicDisk(['url' => 'http://localhost:9999/storage']);

        $media = $this->publicMedia();

        $this->assertSame(
            'http://localhost:9999/storage/'.$media->path,
            $this->resolver()->url($media),
        );
    }

    public function test_private_media_url_is_unaffected_by_disk_configuration(): void
    {
        $this->fakePublicDisk(['url' => 'https://cdn.example.test/assets']);

        $media = Media::factory()->create();

        $this->assertSame(route('media.file', $media), $this->resolver()->url($media));
        $this->assertStringNotContainsString($media->path, $this->resolver()->url($media));
    }

    public function test_same_origin_disk_url_resolves_absolute_for_consumers_requiring_it(): void
    {
        $this->fakePublicDisk(['url' => config('app.url').'/storage']);

        $media = $this->publicMedia();

        $url = $this->resolver()->absoluteUrl($media);

        $this->assertSame(config('app.url').'/storage/'.$media->path, $url);
        $this->assertSame(
            config('app.url').'/storage/'.$media->variantPath('thumb'),
            $this->resolver()->absoluteUrl($media, 'thumb'),
        );
    }

    public function test_unconfigured_disk_url_resolves_absolute_for_consumers_requiring_it(): void
    {
        $this->fakePublicDisk();

        $media = $this->publicMedia();

        $this->assertSame(config('app.url').'/storage/'.$media->path, $this->resolver()->absoluteUrl($media));
    }

    public function test_external_cdn_disk_url_is_already_absolute_and_unchanged(): void
    {
        $this->fakePublicDisk(['url' => 'https://cdn.example.test/assets']);

        $media = $this->publicMedia();

        $this->assertSame(
            'https://cdn.example.test/assets/'.$media->path,
            $this->resolver()->absoluteUrl($media),
        );
    }

    public function test_private_media_absolute_url_stays_on_the_authenticated_route(): void
    {
        $media = Media::factory()->create();

        $this->assertSame(route('media.file', $media), $this->resolver()->absoluteUrl($media));
        $this->assertStringNotContainsString($media->path, $this->resolver()->absoluteUrl($media));
    }
}
