<?php

namespace Tests\Feature\Blocks;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FeatureListStageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $config
     */
    private function makeFeaturePage(array $config): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'feature_list',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => $config,
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $title, array $extra = []): array
    {
        return array_merge([
            'title' => $title,
            'description' => $title.' description.',
            'image_media_id' => null,
            'link_label' => null,
            'link_url' => null,
        ], $extra);
    }

    public function test_two_items_render_the_stage_and_the_fallback_panels(): void
    {
        $page = $this->makeFeaturePage([
            'eyebrow' => 'What we do',
            'heading' => 'Development and building materials',
            'intro' => null,
            'columns' => 2,
            'items' => [
                $this->item('Real estate development', ['link_label' => 'Explore projects', 'link_url' => '/projects']),
                $this->item('Ready-mix concrete'),
            ],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        // The stage exists for script-driven large screens; the fallback
        // panels carry the same content for everyone else.
        $response->assertSee('wwd-stage', false);
        $response->assertSee('data-stage-media', false);
        $response->assertSee('data-stage-progress', false);
        $response->assertSee('wwd-fallback', false);
        $response->assertSeeText('Real estate development');
        $response->assertSeeText('Ready-mix concrete');
        $response->assertSeeText('Explore projects');
    }

    public function test_a_single_item_renders_a_split_panel_without_a_stage(): void
    {
        $page = $this->makeFeaturePage([
            'eyebrow' => null,
            'heading' => 'One thing we do',
            'intro' => null,
            'columns' => 2,
            'items' => [$this->item('Real estate development')],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSee('wwd-stage', false);
        $response->assertSeeText('Real estate development');
    }

    public function test_items_validate_with_image_and_link_fields(): void
    {
        $block = app(BlockRegistry::class)->get('feature_list');

        $validated = $block->validatedConfig([
            'heading' => 'What we do',
            'items' => [
                $this->item('Real estate development', ['link_label' => 'Explore projects', 'link_url' => '/projects']),
            ],
            'columns' => 2,
        ]);

        $this->assertSame('/projects', $validated['items'][0]['link_url']);
        $this->assertSame([], $block->mediaIds($validated));
    }

    public function test_an_item_with_an_unsafe_link_url_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(BlockRegistry::class)->get('feature_list')->validatedConfig([
            'heading' => 'What we do',
            'items' => [
                $this->item('Real estate development', ['link_label' => 'Click', 'link_url' => 'javascript:alert(1)']),
            ],
            'columns' => 2,
        ]);
    }

    public function test_an_item_with_an_unknown_key_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(BlockRegistry::class)->get('feature_list')->validatedConfig([
            'heading' => 'What we do',
            'items' => [
                $this->item('Real estate development', ['surprise' => 'nope']),
            ],
            'columns' => 2,
        ]);
    }
}
