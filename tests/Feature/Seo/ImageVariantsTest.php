<?php

namespace Tests\Feature\Seo;

use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageVariantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');
    }

    public function test_upload_generates_thumb_medium_and_webp_variants(): void
    {
        $media = $this->storeImage();

        $disk = Storage::disk('public');

        $this->assertTrue($disk->exists($media->path));
        $this->assertTrue($disk->exists($media->variantPath('thumb')));
        $this->assertTrue($disk->exists($media->variantPath('medium')));

        if (! (gd_info()['WebP Support'] ?? false)) {
            $this->markTestSkipped('GD was built without WebP support.');
        }

        $this->assertTrue($disk->exists($media->variantPath('webp')));
        $this->assertTrue($disk->exists($media->variantPath('placeholder')));
    }

    public function test_an_unavailable_optional_variant_never_fails_the_upload(): void
    {
        // AVIF encoding depends on the GD build. Where it is unavailable
        // the upload must still succeed — the variant is simply absent.
        $media = $this->storeImage();

        $this->assertNotNull($media->getKey());
        $this->assertTrue(Storage::disk('public')->exists($media->path));

        if (! (gd_info()['AVIF Support'] ?? false)) {
            $this->assertFalse(Storage::disk('public')->exists($media->variantPath('avif')));
        }
    }

    public function test_srcset_covers_the_same_format_variants(): void
    {
        $media = $this->storeImage();

        $srcset = app(MediaUrlResolver::class)->srcset($media);

        $this->assertStringContainsString('200w', $srcset);
        $this->assertStringContainsString('1280w', $srcset);
    }

    public function test_display_alt_falls_back_honestly_and_never_invents_a_description(): void
    {
        $withAlt = Media::factory()->public()->create(['alt_text' => 'Borak tower at dusk', 'title' => 'Tower']);
        $withTitle = Media::factory()->public()->create(['alt_text' => null, 'title' => 'Tower photo']);
        $withNeither = Media::factory()->public()->create(['alt_text' => null, 'title' => null]);

        $this->assertSame('Borak tower at dusk', $withAlt->displayAlt());
        $this->assertSame('Tower photo', $withTitle->displayAlt());
        $this->assertNull($withNeither->displayAlt());
    }

    public function test_the_image_component_renders_srcset_dimensions_and_alt(): void
    {
        $media = Media::factory()->public()->create([
            'alt_text' => 'Borak tower at dusk',
            'width' => 800,
            'height' => 600,
        ]);

        $html = Blade::render('<x-ui.image :media="$media" sizes="(max-width: 640px) 100vw, 800px" />', [
            'media' => $media,
        ]);

        $this->assertStringContainsString('srcset=', $html);
        $this->assertStringContainsString('200w', $html);
        $this->assertStringContainsString('1280w', $html);
        $this->assertStringContainsString('sizes="(max-width: 640px) 100vw, 800px"', $html);
        $this->assertStringContainsString('width="800"', $html);
        $this->assertStringContainsString('height="600"', $html);
        $this->assertStringContainsString('alt="Borak tower at dusk"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_the_image_component_renders_an_empty_alt_for_decorative_images(): void
    {
        $media = Media::factory()->public()->create(['alt_text' => null, 'title' => null]);

        $html = Blade::render('<x-ui.image :media="$media" alt="" />', ['media' => $media]);

        $this->assertStringContainsString('alt=""', $html);
    }

    private function storeImage(): Media
    {
        $actor = User::factory()->create();
        $file = UploadedFile::fake()->image('photo.jpg', 800, 600);

        return app(MediaStorageService::class)->store(
            $file,
            ['title' => 'Test photo', 'visibility' => Media::VISIBILITY_PUBLIC],
            $actor,
        );
    }
}
