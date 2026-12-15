<?php

namespace Tests\Feature\Navigation;

use App\Filament\Resources\Navigation\Pages\CreateNavigationItem;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MenuFileLinkTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_file_menu_item_renders_in_the_header_and_opens_in_a_new_tab(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'about-us']);
        $file = Media::factory()->public()->document()->create(['title' => 'Annual Report 2025']);

        $item = NavigationItem::factory()->forFile($file)->create(['label' => 'Annual Report 2025']);

        $this->assertTrue($item->isRenderable());
        $this->assertTrue($item->opensInNewTab());
        $this->assertStringStartsWith('/storage/', $item->resolvedUrl());
        $this->assertStringEndsWith('.pdf', $item->resolvedUrl());

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('Annual Report 2025', $header);
        $this->assertStringContainsString($item->resolvedUrl(), $header);
        $this->assertStringContainsString('target="_blank"', $header);
    }

    public function test_private_file_menu_item_is_hidden_from_the_public_menu(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'about-us']);
        $file = Media::factory()->document()->create(['title' => 'Board Minutes']);

        $item = NavigationItem::factory()->forFile($file)->create(['label' => 'Board Minutes']);

        $this->assertFalse($item->isRenderable());

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringNotContainsString('Board Minutes', $header);
    }

    public function test_menu_item_with_a_deleted_file_is_hidden(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'about-us']);
        $file = Media::factory()->public()->document()->create(['title' => 'Old Notice']);

        $item = NavigationItem::factory()->forFile($file)->create(['label' => 'Old Notice']);

        $this->assertTrue($item->isRenderable());

        DB::table('media')->where('id', $file->getKey())->delete();

        $this->assertFalse($item->fresh()->isRenderable());

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringNotContainsString('Old Notice', $header);
    }

    public function test_creating_a_file_menu_item_registers_a_media_reference(): void
    {
        $file = Media::factory()->public()->document()->create();

        $item = NavigationItem::factory()->forFile($file)->create();

        $this->assertTrue(MediaReference::query()
            ->where('media_id', $file->getKey())
            ->where('referenceable_type', $item->getMorphClass())
            ->where('referenceable_id', $item->getKey())
            ->where('reference_field', 'media_id')
            ->exists());
    }

    public function test_content_manager_can_create_a_file_menu_item(): void
    {
        $file = Media::factory()->public()->document()->create(['title' => 'Annual Report 2025']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Annual Report 2025',
                'link_type' => 'file',
                'media_id' => $file->getKey(),
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => null,
                'target' => NavigationItem::TARGET_BLANK,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('navigation_items', [
            'label' => 'Annual Report 2025',
            'media_id' => $file->getKey(),
            'page_id' => null,
            'url' => null,
            'target' => NavigationItem::TARGET_BLANK,
        ]);
    }

    public function test_file_menu_item_rejects_a_non_previewable_document(): void
    {
        $document = Media::factory()->public()->create([
            'category' => Media::CATEGORY_DOCUMENT,
            'extension' => 'doc',
            'mime_type' => 'application/msword',
            'original_name' => 'notes.doc',
            'width' => null,
            'height' => null,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Notes',
                'link_type' => 'file',
                'media_id' => $document->getKey(),
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => null,
                'target' => NavigationItem::TARGET_BLANK,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['media_id']);

        $this->assertDatabaseMissing('navigation_items', ['label' => 'Notes']);
    }

    public function test_the_model_rejects_an_item_with_a_page_and_a_file(): void
    {
        $page = Page::factory()->published()->create();
        $file = Media::factory()->public()->document()->create();

        $this->expectException(ValidationException::class);

        NavigationItem::create([
            'label' => 'Broken',
            'location' => NavigationItem::LOCATION_HEADER,
            'page_id' => $page->getKey(),
            'media_id' => $file->getKey(),
            'url' => null,
            'sort_order' => 10,
            'is_active' => true,
            'target' => NavigationItem::TARGET_SELF,
        ]);
    }
}
