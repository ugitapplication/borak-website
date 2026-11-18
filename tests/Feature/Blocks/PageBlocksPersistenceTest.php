<?php

namespace Tests\Feature\Blocks;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageBlocksPersistenceTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_blocks_mode_page_can_be_created_and_persists_blocks_in_order(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Builder Page',
                'slug' => 'builder-page',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'A development above the ordinary', 'align' => 'left', '_enabled' => true],
                    ],
                    [
                        'type' => 'cta',
                        'data' => ['heading' => 'Talk to us', 'button_label' => 'Contact', 'button_url' => '/contact', '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'builder-page')->firstOrFail();
        $this->assertSame(Page::CONTENT_TYPE_BLOCKS, $page->content_type);

        $blocks = $page->blocks()->get();
        $this->assertCount(2, $blocks);
        $this->assertSame([0, 1], $blocks->pluck('sort_order')->all());
        $this->assertSame(['hero', 'cta'], $blocks->pluck('block_type')->all());
        $this->assertSame([1, 1], $blocks->pluck('schema_version')->all());
        $this->assertSame('A development above the ordinary', $blocks[0]->config['heading']);
        $this->assertTrue($blocks[0]->is_enabled);
        $this->assertNotEmpty($blocks[0]->uuid);
        $this->assertSame($manager->getKey(), $blocks[0]->created_by);
    }

    public function test_block_types_outside_the_registry_are_rejected_and_nothing_is_persisted(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Evil Page',
                'slug' => 'evil-page',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'evil_script',
                        'data' => ['heading' => 'Should not exist'],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create');

        $this->assertDatabaseMissing('pages', ['slug' => 'evil-page']);
        $this->assertDatabaseCount('page_blocks', 0);
    }

    public function test_an_invalid_block_configuration_rejects_the_whole_save(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Broken Builder',
                'slug' => 'broken-builder',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'Valid heading', 'align' => 'left', '_enabled' => true],
                    ],
                    [
                        'type' => 'cta',
                        'data' => ['heading' => 'Also fine', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)', '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['blocks']);

        $this->assertDatabaseMissing('pages', ['slug' => 'broken-builder']);
        $this->assertDatabaseCount('page_blocks', 0);
    }

    public function test_cloned_blocks_sharing_a_key_are_assigned_distinct_identities(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $sharedKey = '11111111-1111-4111-8111-111111111111';

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Cloned Blocks',
                'slug' => 'cloned-blocks',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'First', 'align' => 'left', '_key' => $sharedKey, '_enabled' => true],
                    ],
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'Second', 'align' => 'left', '_key' => $sharedKey, '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $uuids = Page::query()->where('slug', 'cloned-blocks')->firstOrFail()
            ->blocks()->pluck('uuid')->all();

        $this->assertCount(2, $uuids);
        $this->assertSame(2, count(array_unique($uuids)));
        $this->assertContains($sharedKey, $uuids);
    }

    public function test_editing_reorders_blocks_and_removes_deleted_ones(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);
        $hero = $page->blocks()->create([
            'block_type' => 'hero',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['heading' => 'Keep me', 'align' => 'left', 'eyebrow' => null, 'description' => null, 'background_media_id' => null, 'cta_label' => null, 'cta_url' => null],
            'is_enabled' => true,
        ]);
        $statistics = $page->blocks()->create([
            'block_type' => 'statistics',
            'sort_order' => 1,
            'schema_version' => 1,
            'config' => ['items' => [['label' => 'Delivered', 'value' => '1,200', 'description' => null]]],
            'is_enabled' => true,
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => $page->title,
                'slug' => $page->slug,
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'statistics',
                        'data' => ['items' => [['label' => 'Delivered', 'value' => '1,200', 'description' => null]], '_key' => $statistics->uuid, '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $blocks = $page->blocks()->get();
        $this->assertCount(1, $blocks);
        $this->assertSame('statistics', $blocks[0]->block_type);
        $this->assertSame(0, $blocks[0]->sort_order);
        $this->assertDatabaseMissing('page_blocks', ['uuid' => $hero->uuid]);
    }

    public function test_switching_modes_preserves_both_payloads(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $html = '<p>Legacy hand-written body.</p>';

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Mode Switch',
                'slug' => 'mode-switch',
                'content' => $html,
                'template' => 'default',
                'status' => PageStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'mode-switch')->firstOrFail();

        // Switch to blocks mode and add a block; the HTML must survive.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => $page->title,
                'slug' => $page->slug,
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'cta',
                        'data' => ['heading' => 'Stay in touch', 'button_label' => 'Contact', 'button_url' => '/contact', '_enabled' => true],
                    ],
                ],
                'template' => 'default',
                'status' => PageStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame($html, $page->content);
        $this->assertSame(1, $page->blocks()->count());

        // Switch back to rich text; the block must survive.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => $page->title,
                'slug' => $page->slug,
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => $html,
                'template' => 'default',
                'status' => PageStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame($html, $page->content);
        $this->assertSame(1, $page->blocks()->count());
        $this->assertSame('cta', $page->blocks()->first()->block_type);
    }

    public function test_publishing_a_blocks_page_requires_at_least_one_enabled_block(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Disabled Builder',
                'slug' => 'disabled-builder',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'Hidden', 'align' => 'left', '_enabled' => false],
                    ],
                ],
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['blocks']);

        $this->assertDatabaseMissing('pages', ['slug' => 'disabled-builder']);
    }

    public function test_publishing_a_blocks_page_with_a_known_enabled_block_succeeds(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Published Builder',
                'slug' => 'published-builder',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'Visible', 'align' => 'left', '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'published-builder')->firstOrFail();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
    }
}
