<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Pages\PageDuplicator;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageDuplicatorTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_duplicating_a_published_page_creates_a_draft_copy(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'About Borak',
            'slug' => 'about-borak',
            'content' => '<p>Borak company profile.</p>',
        ]);

        $copy = app(PageDuplicator::class)->duplicate($page);

        $this->assertNotSame($page->getKey(), $copy->getKey());
        $this->assertSame('About Borak (Copy)', $copy->title);
        $this->assertSame('about-borak-copy', $copy->slug);
        $this->assertSame(PageStatus::Draft, $copy->status);
        $this->assertNull($copy->published_at);
        $this->assertSame('<p>Borak company profile.</p>', $copy->content);
        $this->assertSame(0, $copy->revisions()->count());

        $original = $page->fresh();
        $this->assertSame(PageStatus::Published, $original->status);
        $this->assertSame('about-borak', $original->slug);
    }

    public function test_duplicating_copies_blocks_with_new_uuids_and_remapped_parents(): void
    {
        $page = Page::factory()->create([
            'title' => 'Landing',
            'slug' => 'landing',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        $parent = PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'hero',
            'sort_order' => 0,
            'config' => ['heading' => 'Hello Borak'],
        ]);
        $child = PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'parent_uuid' => $parent->uuid,
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['label' => 'Enquire now'],
        ]);

        $copy = app(PageDuplicator::class)->duplicate($page);

        $copiedBlocks = $copy->blocks()->orderBy('sort_order')->orderBy('id')->get();

        $this->assertSame(['hero', 'cta'], $copiedBlocks->pluck('block_type')->all());
        $this->assertSame(['Hello Borak'], [$copiedBlocks[0]->config['heading']]);
        $this->assertSame(['Enquire now'], [$copiedBlocks[1]->config['label']]);

        $this->assertNotSame($parent->uuid, $copiedBlocks[0]->uuid);
        $this->assertNotSame($child->uuid, $copiedBlocks[1]->uuid);
        $this->assertSame($copiedBlocks[0]->uuid, $copiedBlocks[1]->parent_uuid);
        $this->assertSame(2, PageBlock::query()->where('page_id', $page->getKey())->count());
    }

    public function test_duplicating_twice_produces_unique_slugs(): void
    {
        $page = Page::factory()->create(['title' => 'Services', 'slug' => 'services']);

        $first = app(PageDuplicator::class)->duplicate($page);
        $second = app(PageDuplicator::class)->duplicate($page);

        $this->assertSame('services-copy', $first->slug);
        $this->assertSame('services-copy-2', $second->slug);
    }

    public function test_content_manager_can_duplicate_a_page_from_the_list(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create(['title' => 'News', 'slug' => 'news-page']);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('duplicate', $page)
            ->assertNotified('Page duplicated');

        $copy = Page::query()->where('slug', 'news-page-copy')->firstOrFail();

        $this->assertSame(PageStatus::Draft, $copy->status);
        $this->assertSame($manager->getKey(), $copy->created_by);
    }

    public function test_duplicating_the_homepage_produces_a_regular_draft(): void
    {
        $homepage = Page::factory()->create(['title' => 'Home', 'slug' => 'home']);

        $copy = app(PageDuplicator::class)->duplicate($homepage);

        $this->assertSame('home-copy', $copy->slug);
        $this->assertFalse($copy->isHomepage());
        $this->assertSame(PageStatus::Draft, $copy->status);
    }
}
