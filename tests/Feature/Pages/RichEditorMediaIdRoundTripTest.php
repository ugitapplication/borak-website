<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\RichEditor\Plugins\TipTapExtensions\DataMediaIdExtension;
use App\Models\Media;
use App\Models\Page;
use App\Support\Roles;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Proves that the stable media identifier (`data-media-id`) survives the
 * Filament RichEditor PHP state-cast cycle: stored HTML → ProseMirror JSON
 * (hydration) → stored HTML (dehydration), including reopening and a second
 * save.
 *
 * The browser-side Tiptap extensions cannot be executed here; these tests
 * cover the server-side conversion that every save and edit traverses.
 */
class RichEditorMediaIdRoundTripTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function mediaImageHtml(Media $media): string
    {
        return '<p>Test image</p><img src="https://example.test/storage/media/test.jpg" data-media-id="'.$media->getKey().'" alt="Test image">';
    }

    public function test_plugin_registers_the_php_extension_and_published_js_asset(): void
    {
        $plugin = MediaImagePlugin::make();

        $phpExtensions = $plugin->getTipTapPhpExtensions();
        $this->assertCount(1, $phpExtensions);
        $this->assertInstanceOf(DataMediaIdExtension::class, $phpExtensions[0]);

        $jsExtensions = $plugin->getTipTapJsExtensions();
        $this->assertCount(1, $jsExtensions);
        $this->assertSame(
            FilamentAsset::getScriptSrc('borak-media-image', 'borak/cms'),
            $jsExtensions[0],
        );
        $this->assertStringContainsString('js/borak/cms/borak-media-image.js', $jsExtensions[0]);
        $this->assertStringContainsString('data-media-id', (string) file_get_contents(
            resource_path('js/filament/borak-media-image.js'),
        ));
    }

    public function test_editor_component_renders_the_media_extension_asset_url(): void
    {
        $page = Page::factory()->create(['template' => 'default']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSee('borak-media-image.js', false);
    }

    public function test_hydration_exposes_the_media_id_in_the_editor_document(): void
    {
        $media = Media::factory()->public()->create();

        $page = Page::factory()->create([
            'content' => $this->mediaImageHtml($media),
            'content_type' => Page::CONTENT_TYPE_HTML,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $document = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->get('data.content');

        $this->assertIsArray($document);

        $image = collect($document['content'])->firstWhere('type', 'image');

        $this->assertIsArray($image);
        $this->assertSame((string) $media->getKey(), (string) $image['attrs']['dataMediaId']);
        $this->assertSame('https://example.test/storage/media/test.jpg', $image['attrs']['src']);
        $this->assertSame('Test image', $image['attrs']['alt']);
    }

    public function test_relative_media_urls_survive_the_editor_round_trip(): void
    {
        $media = Media::factory()->public()->create();

        $page = Page::factory()->create([
            'content' => '<p>Relative image</p><img src="/storage/media/variants/medium/test.jpg" data-media-id="'.$media->getKey().'" alt="Relative">',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $document = $component->get('data.content');
        $image = collect($document['content'])->firstWhere('type', 'image');

        $this->assertSame('/storage/media/variants/medium/test.jpg', $image['attrs']['src']);
        $this->assertSame((string) $media->getKey(), (string) $image['attrs']['dataMediaId']);

        $component->call('save')->assertHasNoFormErrors();

        $saved = (string) $page->fresh()->content;

        $this->assertStringContainsString('src="/storage/media/variants/medium/test.jpg"', $saved);
        $this->assertStringContainsString('data-media-id="'.$media->getKey().'"', $saved);
    }

    public function test_dehydration_keeps_the_media_id_when_creating_a_page(): void
    {
        $media = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Media page',
                'slug' => 'media-page',
                'content' => $this->mediaImageHtml($media),
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $content = (string) Page::query()->where('slug', 'media-page')->firstOrFail()->content;

        $this->assertStringContainsString('<img', $content);
        $this->assertStringContainsString('data-media-id="'.$media->getKey().'"', $content);
        $this->assertStringContainsString('src="https://example.test/storage/media/test.jpg"', $content);
        $this->assertStringContainsString('alt="Test image"', $content);
    }

    public function test_reopening_and_second_save_preserve_the_media_id(): void
    {
        $media = Media::factory()->public()->create();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'content' => $this->mediaImageHtml($media),
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $firstSave = (string) $page->fresh()->content;

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $secondSave = (string) $page->fresh()->content;

        $this->assertStringContainsString('data-media-id="'.$media->getKey().'"', $firstSave);
        $this->assertSame($firstSave, $secondSave);
    }

    public function test_images_without_a_media_id_keep_their_existing_behaviour(): void
    {
        $html = '<p>Plain image</p><img src="https://example.test/storage/media/plain.jpg" alt="Plain">';

        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'content' => $html,
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
        ]);

        $this->actingAs($manager);

        $test = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $document = $test->get('data.content');
        $image = collect($document['content'])->firstWhere('type', 'image');

        $this->assertIsArray($image);
        $this->assertSame('https://example.test/storage/media/plain.jpg', $image['attrs']['src']);
        $this->assertSame('Plain', $image['attrs']['alt']);
        $this->assertArrayNotHasKey('dataMediaId', $image['attrs']);

        $test->call('save')->assertHasNoFormErrors();

        $saved = (string) $page->fresh()->content;

        $this->assertStringContainsString('src="https://example.test/storage/media/plain.jpg"', $saved);
        $this->assertStringContainsString('alt="Plain"', $saved);
        $this->assertStringNotContainsString('data-media-id', $saved);
    }

    public function test_media_id_is_stored_but_not_exposed_by_public_rendering(): void
    {
        $media = Media::factory()->public()->create();

        Page::factory()->published()->create([
            'title' => 'Media rendering',
            'slug' => 'media-rendering',
            'content' => $this->mediaImageHtml($media),
            'content_type' => Page::CONTENT_TYPE_HTML,
        ]);

        $this->get('/media-rendering')
            ->assertOk()
            ->assertSee('<img src="https://example.test/storage/media/test.jpg" alt="Test image" />', false)
            ->assertDontSee('data-media-id', false);
    }
}
