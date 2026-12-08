<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Media;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 5a: the beautiful image picker (one reusable component) and the
 * Share image field for the Page's existing og_image_id. The picker
 * lists public images only, filters by format, and applies a selection
 * only through selectMedia; the Page form rejects anything that is not
 * a public image at save time.
 */
class Phase5aShareImagePickerTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function page(): Page
    {
        return Page::factory()->create(['template' => 'default']);
    }

    private function pickerField(Page $page): MediaPickerField
    {
        $test = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $field = $test->instance()->getSchemaComponent('form.edit.og_image_id');

        $this->assertInstanceOf(MediaPickerField::class, $field);

        return $field;
    }

    public function test_search_library_lists_public_images_only_with_format_filters_and_counts(): void
    {
        $jpgOne = Media::factory()->public()->create(['title' => 'Tower dawn', 'extension' => 'jpg']);
        $jpgTwo = Media::factory()->public()->create(['title' => 'Tower dusk', 'extension' => 'jpeg']);
        $png = Media::factory()->public()->create(['title' => 'Site plan', 'extension' => 'png', 'mime_type' => 'image/png']);
        Media::factory()->create(['title' => 'Private draft', 'extension' => 'jpg']);
        Media::factory()->public()->document()->create(['title' => 'Brochure']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $result = $this->pickerField($this->page())->searchLibrary('', 1, 'all');

        $this->assertSame(3, $result['total']);
        $this->assertSame(
            [$png->getKey(), $jpgTwo->getKey(), $jpgOne->getKey()],
            array_map(static fn (array $item): int => (int) $item['id'], $result['items']),
        );
        $this->assertSame([
            ['value' => 'all', 'label' => 'All', 'count' => 3],
            ['value' => 'jpg', 'label' => 'JPG', 'count' => 2],
            ['value' => 'png', 'label' => 'PNG', 'count' => 1],
        ], $result['filters']);

        $pngOnly = $this->pickerField($this->page())->searchLibrary('', 1, 'png');

        $this->assertSame(1, $pngOnly['total']);
        $this->assertSame('png', $pngOnly['filter']);
        $this->assertSame([(string) $png->getKey()], array_column($pngOnly['items'], 'id'));

        // An unknown filter falls back to all instead of an empty grid.
        $unknown = $this->pickerField($this->page())->searchLibrary('', 1, 'tiff');

        $this->assertSame('all', $unknown['filter']);
        $this->assertSame(3, $unknown['total']);
    }

    public function test_search_library_searches_titles_and_file_names(): void
    {
        Media::factory()->public()->create(['title' => 'Sunset over Dhaka', 'original_name' => 'sunset.jpg']);
        Media::factory()->public()->create(['title' => 'Tower lobby', 'original_name' => 'lobby.jpg']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $result = $this->pickerField($this->page())->searchLibrary('sunset', 1, 'all');

        $this->assertSame(1, $result['total']);
        $this->assertSame('Sunset over Dhaka', $result['items'][0]['title']);
    }

    public function test_select_media_applies_a_public_image_and_refuses_private_or_document_media(): void
    {
        $public = Media::factory()->public()->create();
        $private = Media::factory()->create();
        $document = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->call('callSchemaComponentMethod', 'form.edit.og_image_id', 'selectMedia', ['mediaId' => $private->getKey()])
            ->assertSet('data.og_image_id', null)
            ->call('callSchemaComponentMethod', 'form.edit.og_image_id', 'selectMedia', ['mediaId' => $document->getKey()])
            ->assertSet('data.og_image_id', null)
            ->call('callSchemaComponentMethod', 'form.edit.og_image_id', 'selectMedia', ['mediaId' => $public->getKey()])
            ->assertSet('data.og_image_id', $public->getKey());
    }

    public function test_saving_a_page_with_a_public_share_image_persists_og_image_id(): void
    {
        $public = Media::factory()->public()->create();
        $page = $this->page();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Share image page',
                'slug' => $page->slug,
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
                'og_image_id' => $public->getKey(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($public->getKey(), $page->refresh()->og_image_id);
    }

    public function test_saving_a_page_with_a_private_share_image_fails_validation(): void
    {
        $private = Media::factory()->create();
        $page = $this->page();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Share image page',
                'slug' => $page->slug,
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
                'og_image_id' => $private->getKey(),
            ])
            ->call('save')
            ->assertHasFormErrors(['og_image_id']);

        $this->assertNull($page->refresh()->og_image_id);
    }
}
