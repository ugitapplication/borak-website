<?php

namespace Tests\Feature\Seo;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\BlockRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RenderCacheTest extends TestCase
{
    use RefreshDatabase;

    private function makeBlocksPage(string $heading): Page
    {
        $page = Page::factory()->published()->create([
            'slug' => 'cached-page',
            'title' => 'Cached Page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'heading',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['text' => $heading],
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    public function test_a_second_render_serves_the_cached_html_after_the_block_changes(): void
    {
        $page = $this->makeBlocksPage('First heading');

        $this->get('/cached-page')->assertOk()->assertSee('First heading');

        // Change the block without touching any timestamp, the way a
        // stale cache would have to survive: the next render must still
        // serve the cached first heading.
        DB::table('page_blocks')
            ->where('page_id', $page->id)
            ->update(['config' => json_encode(['text' => 'Second heading'])]);

        $this->get('/cached-page')->assertOk()->assertSee('First heading')->assertDontSee('Second heading');
    }

    public function test_republishing_busts_the_render_cache(): void
    {
        $page = $this->makeBlocksPage('First heading');

        $this->get('/cached-page')->assertOk()->assertSee('First heading');

        DB::table('page_blocks')
            ->where('page_id', $page->id)
            ->update(['config' => json_encode(['text' => 'Second heading'])]);

        // A republish touches the page (new updated_at + the updated hook
        // bumps the render generation), so the next render is fresh.
        $page->touch();

        $this->get('/cached-page')->assertOk()->assertSee('Second heading')->assertDontSee('First heading');
    }

    public function test_a_preview_snapshot_is_never_cached(): void
    {
        $page = $this->makeBlocksPage('First heading');

        $this->get('/cached-page')->assertOk()->assertSee('First heading');

        // An unsaved snapshot block (never persisted): the renderer must
        // render it, and the public page must keep serving the cached
        // persisted render afterwards.
        $snapshotBlock = new PageBlock([
            'page_id' => $page->id,
            'block_type' => 'heading',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => ['text' => 'Snapshot heading'],
            'is_enabled' => true,
        ]);
        $snapshotBlock->uuid = (string) Str::uuid();

        $rendered = (string) app(BlockRenderer::class)->render($page, collect([$snapshotBlock]));

        $this->assertStringContainsString('Snapshot heading', $rendered);

        // The public page still serves the cached persisted render.
        $this->get('/cached-page')->assertOk()->assertSee('First heading')->assertDontSee('Snapshot heading');
    }
}
