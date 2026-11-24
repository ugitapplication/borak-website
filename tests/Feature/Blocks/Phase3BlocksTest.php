<?php

namespace Tests\Feature\Blocks;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase3BlocksTest extends TestCase
{
    use RefreshDatabase;

    private function block(string $type): Block
    {
        return app(BlockRegistry::class)->get($type);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, array<int, string>>
     */
    private function validationErrors(string $type, array $config): array
    {
        try {
            $this->block($type)->validatedConfig($config);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail("Expected the [{$type}] configuration to be rejected.");
    }

    /**
     * Minimal valid configs for every Phase 3 block. Media-dependent
     * configs are built by the caller when a public image is needed.
     *
     * @return array<string, array<string, mixed>>
     */
    private function minimalConfigs(?int $imageId = null): array
    {
        return [
            'heading' => ['text' => 'A plain heading'],
            'button' => ['label' => 'Enquire', 'url' => '/contact'],
            'button_group' => ['buttons' => [['label' => 'Enquire', 'url' => '/contact']]],
            'list' => ['items' => ['First item', 'Second item']],
            'quote' => ['text' => 'Stay true to the craft.'],
            'divider' => [],
            'spacer' => [],
            'icon' => [],
            'image' => ['media_id' => $imageId, 'alt' => 'A photo'],
            'video' => ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'map' => ['address' => 'Gulshan, Dhaka'],
            'section' => [],
            'columns' => [],
            'column' => [],
            'group' => [],
            'property_search' => [],
            'mortgage_calculator' => [],
            'faq' => ['items' => [['question' => 'When is it ready?', 'answer' => 'Ask the sales team.']]],
        ];
    }

    /**
     * One invalid value per Phase 3 block (a wrong value, a missing
     * required field, or a reference that does not exist).
     *
     * @return array<string, array<string, mixed>>
     */
    private function invalidConfigs(): array
    {
        return [
            'heading' => ['text' => 'Hello', 'level' => 'h1'],
            'button' => ['label' => 'Go', 'url' => 'javascript:alert(1)'],
            'button_group' => ['buttons' => []],
            'list' => ['items' => []],
            'quote' => ['text' => ''],
            'divider' => ['spacing' => 'huge'],
            'spacer' => ['height' => 200],
            'icon' => ['icon' => 'rocket'],
            'image' => ['media_id' => 999999, 'alt' => 'Missing'],
            'video' => ['url' => 'https://example.com/video.mp4'],
            'map' => ['address' => 'Gulshan, Dhaka', 'zoom' => 5],
            'section' => ['anchor_id' => 'Bad Anchor!'],
            'columns' => ['columns' => 5],
            'column' => ['align' => 'diagonal'],
            'group' => ['background' => 'dark'],
            'property_search' => ['heading' => str_repeat('x', 181)],
            'mortgage_calculator' => ['heading' => str_repeat('x', 181)],
            'faq' => ['items' => []],
        ];
    }

    /**
     * @param  array<int, array{type: string, config: array<string, mixed>, parent?: int|null}>  $specs
     */
    private function makeBlocksPage(array $specs): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        $created = [];

        foreach (array_values($specs) as $index => $spec) {
            $created[$index] = PageBlock::query()->create([
                'page_id' => $page->id,
                'block_type' => $spec['type'],
                'parent_uuid' => isset($spec['parent']) ? $created[$spec['parent']]->uuid : null,
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $spec['config'],
                'is_enabled' => true,
            ]);
        }

        return $page->refresh();
    }

    public function test_phase3_blocks_accept_minimal_valid_configs(): void
    {
        $image = Media::factory()->public()->create();

        foreach ($this->minimalConfigs($image->id) as $type => $config) {
            $validated = $this->block($type)->validatedConfig($config);

            $this->assertIsArray($validated, "Block [{$type}] should validate.");
        }

        $heading = $this->block('heading')->validatedConfig(['text' => 'Hello']);
        $this->assertSame('h2', $heading['level']);
        $this->assertSame('left', $heading['align']);

        $spacer = $this->block('spacer')->validatedConfig([]);
        $this->assertSame(32, $spacer['height']);

        $map = $this->block('map')->validatedConfig(['address' => 'Gulshan, Dhaka']);
        $this->assertSame(15, $map['zoom']);

        $columns = $this->block('columns')->validatedConfig([]);
        $this->assertSame(2, $columns['columns']);

        $column = $this->block('column')->validatedConfig([]);
        $this->assertNull($column['align']);

        $video = $this->block('video')->validatedConfig(['url' => 'https://vimeo.com/123456789']);
        $this->assertSame('https://vimeo.com/123456789', $video['url']);
    }

    public function test_fresh_block_defaults_save_cleanly(): void
    {
        // A block fresh from the library must save: its defaults are valid
        // placeholder copy — except the four types that need real input
        // (an image, a gallery, a project list, a video URL), which are
        // excused by lenient draft saves instead.
        $needsRealInput = ['image', 'gallery', 'project_grid', 'video'];

        foreach (app(BlockRegistry::class)->all() as $type => $definition) {
            $defaults = $definition->defaultConfig();

            if (! in_array($type, $needsRealInput, true)) {
                $validated = $definition->validatedConfig($defaults);
                $this->assertIsArray($validated, "Fresh [{$type}] defaults must pass strict validation.");
            }

            $lenient = $definition->validatedConfig($defaults, strict: false);
            $this->assertIsArray($lenient, "Fresh [{$type}] defaults must pass lenient validation.");
        }
    }

    public function test_phase3_blocks_reject_unknown_configuration_keys(): void
    {
        $image = Media::factory()->public()->create();

        foreach ($this->minimalConfigs($image->id) as $type => $config) {
            $errors = $this->validationErrors($type, [...$config, 'surprise_option' => 'x']);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors, "Block [{$type}] must reject unknown keys.");
        }
    }

    public function test_phase3_blocks_reject_invalid_values(): void
    {
        foreach ($this->invalidConfigs() as $type => $config) {
            $errors = $this->validationErrors($type, $config);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors, "Block [{$type}] must reject its invalid value.");
        }

        // A video from any host outside the YouTube/Vimeo allowlist fails.
        $errors = $this->validationErrors('video', ['url' => 'https://player.example.com/embed/1']);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);

        // An image block must reference a public image, not a private or
        // missing one.
        $private = Media::factory()->create();

        $errors = $this->validationErrors('image', ['media_id' => $private->id, 'alt' => 'Private']);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);

        // A video poster must be a public image when one is given.
        $errors = $this->validationErrors('video', [
            'url' => 'https://youtu.be/dQw4w9WgXcQ',
            'poster_media_id' => $private->id,
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_heading_renders_level_and_escapes_markup(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'heading', 'config' => ['text' => 'A <script>alert(1)</script> heading', 'level' => 'h3', 'align' => 'center']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('<h3', $response->getContent());
        $this->assertStringContainsString('A &lt;script&gt;alert(1)&lt;/script&gt; heading', $response->getContent());
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
    }

    public function test_button_and_button_group_render_links_and_escape_labels(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'button', 'config' => ['label' => 'Go <b>now</b>', 'url' => '/contact', 'variant' => 'outline', 'align' => 'center']],
            ['type' => 'button_group', 'config' => ['buttons' => [
                ['label' => 'First link', 'url' => '/projects'],
                ['label' => 'Second link', 'url' => '/contact'],
            ]]],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Go now');
        $this->assertStringContainsString('Go &lt;b&gt;now&lt;/b&gt;', $response->getContent());
        $this->assertStringNotContainsString('<b>now</b>', $response->getContent());
        $this->assertStringContainsString('href="/contact"', $response->getContent());
        $this->assertStringContainsString('href="/projects"', $response->getContent());
        $response->assertSeeText('First link');
        $response->assertSeeText('Second link');
    }

    public function test_list_renders_each_style_and_escapes_items(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'list', 'config' => ['items' => ['Plain <em>item</em>'], 'style' => 'bullet']],
            ['type' => 'list', 'config' => ['items' => ['One', 'Two'], 'style' => 'number']],
            ['type' => 'list', 'config' => ['items' => ['Checked'], 'style' => 'check']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('Plain &lt;em&gt;item&lt;/em&gt;', $response->getContent());
        $this->assertStringNotContainsString('<em>item</em>', $response->getContent());
        $this->assertStringContainsString('<ol', $response->getContent());
        $response->assertSeeText('Checked');
    }

    public function test_quote_renders_attribution_link_and_escapes_text(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'quote', 'config' => ['text' => 'A <b>bold</b> claim', 'attribution' => 'Someone <i>famous</i>', 'cite_url' => 'https://example.com/source']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('<blockquote', $response->getContent());
        $this->assertStringContainsString('A &lt;b&gt;bold&lt;/b&gt; claim', $response->getContent());
        $this->assertStringContainsString('Someone &lt;i&gt;famous&lt;/i&gt;', $response->getContent());
        $this->assertStringContainsString('href="https://example.com/source"', $response->getContent());
    }

    public function test_divider_and_spacer_render(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'divider', 'config' => ['spacing' => 'large']],
            ['type' => 'spacer', 'config' => ['height' => 48]],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('<hr', $response->getContent());
        $this->assertStringContainsString('height: 48px', $response->getContent());
    }

    public function test_icon_renders_inline_svg_and_escapes_label(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'icon', 'config' => ['icon' => 'star', 'label' => 'Rated <b>highly</b>', 'size' => 'large']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertStringContainsString('Rated &lt;b&gt;highly&lt;/b&gt;', $response->getContent());
        $this->assertStringNotContainsString('<b>highly</b>', $response->getContent());
    }

    public function test_image_renders_only_for_a_public_image(): void
    {
        $image = Media::factory()->public()->create(['alt_text' => 'image-marker-alt']);

        $page = $this->makeBlocksPage([
            ['type' => 'image', 'config' => ['media_id' => $image->id, 'alt' => 'Author alt text', 'caption' => 'A caption']],
            ['type' => 'cta', 'config' => ['heading' => 'Survives the flip', 'button_label' => 'Go', 'button_url' => '/contact']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('alt="Author alt text"', $response->getContent());
        $response->assertSeeText('A caption');

        $image->update(['visibility' => Media::VISIBILITY_PRIVATE]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringNotContainsString('Author alt text', $response->getContent());
        $response->assertSeeText('Survives the flip');
    }

    public function test_video_renders_lazy_allowlisted_embeds(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'video', 'config' => ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Demo video']],
            ['type' => 'video', 'config' => ['url' => 'https://vimeo.com/123456789']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $response->getContent());
        $this->assertStringContainsString('https://player.vimeo.com/video/123456789', $response->getContent());
        $this->assertStringContainsString('title="Demo video"', $response->getContent());
        $this->assertStringContainsString('loading="lazy"', $response->getContent());
        $this->assertStringNotContainsString('youtube.com/watch', $response->getContent());
    }

    public function test_map_renders_embed_with_encoded_address_and_credit(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'map', 'config' => ['address' => 'Gulshan 1, Dhaka', 'zoom' => 16]],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('https://www.google.com/maps?q=Gulshan+1%2C+Dhaka', $response->getContent());
        $this->assertStringContainsString('z=16', $response->getContent());
        $response->assertSeeText('Gulshan 1, Dhaka');
        $response->assertSeeText('Map data by Google');
    }

    public function test_section_nests_children(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'section', 'config' => ['background' => 'light', 'padding' => 'large', 'anchor_id' => 'about']],
            ['type' => 'heading', 'config' => ['text' => 'Nested section heading'], 'parent' => 0],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('id="about"', $response->getContent());
        $response->assertSeeText('Nested section heading');
    }

    public function test_columns_nest_column_children_only(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'columns', 'config' => ['columns' => 2, 'gap' => 'medium']],
            ['type' => 'column', 'config' => [], 'parent' => 0],
            ['type' => 'column', 'config' => [], 'parent' => 0],
            ['type' => 'heading', 'config' => ['text' => 'Left column heading'], 'parent' => 1],
            ['type' => 'heading', 'config' => ['text' => 'Right column heading'], 'parent' => 2],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeInOrder(['Left column heading', 'Right column heading']);
    }

    public function test_group_nests_children(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'group', 'config' => ['background' => 'light', 'padding' => 'small']],
            ['type' => 'quote', 'config' => ['text' => 'Grouped quote'], 'parent' => 0],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Grouped quote');
    }

    public function test_property_search_form_posts_to_projects_route_without_a_price_field(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'property_search', 'config' => ['heading' => 'Find your home', 'eyebrow' => 'Search']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('action="'.route('projects.index').'"', $response->getContent());
        $this->assertStringContainsString('name="search"', $response->getContent());
        // The bar is the dark-glass variant, never the solid white one.
        $this->assertStringContainsString('search-dark-glass', $response->getContent());
        // The homepage bar is one input only: the other filters live on
        // the projects listing page, never on the homepage.
        $this->assertStringNotContainsString('name="category"', $response->getContent());
        $this->assertStringNotContainsString('name="location"', $response->getContent());
        $this->assertStringNotContainsString('name="size"', $response->getContent());
        $this->assertStringNotContainsString('name="status"', $response->getContent());
        $this->assertStringNotContainsString('name="price"', $response->getContent());
        $this->assertStringNotContainsString('name="min_price"', $response->getContent());
        $this->assertStringNotContainsString('name="max_price"', $response->getContent());
        // The bar shows no heading: a stored heading is accepted
        // by validation but never rendered.
        $response->assertDontSeeText('Find your home');
    }

    public function test_mortgage_calculator_renders_empty_inputs_and_labels_the_rate_as_an_assumption(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'mortgage_calculator', 'config' => ['heading' => 'Work out the instalment']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('name="property_price"', $content);
        $this->assertStringContainsString('name="down_payment"', $content);
        $this->assertStringContainsString('name="years"', $content);
        $this->assertStringContainsString('name="annual_rate"', $content);
        $this->assertStringContainsString('your assumption', $content);
        $this->assertStringContainsString('Estimated monthly instalment', $content);
        $this->assertStringNotContainsString('value="', $content);
        $response->assertSeeText('Work out the instalment');
    }

    public function test_faq_renders_details_and_json_ld_with_escaped_answers(): void
    {
        $page = $this->makeBlocksPage([
            ['type' => 'faq', 'config' => [
                'heading' => 'Common questions',
                'items' => [
                    ['question' => 'Is the answer <b>safe</b>?', 'answer' => 'Yes <script>alert(1)</script> plain text.'],
                ],
            ]],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('<details', $content);
        $this->assertStringContainsString('<summary', $content);
        $this->assertStringContainsString('Is the answer &lt;b&gt;safe&lt;/b&gt;?', $content);
        $this->assertStringContainsString('Yes &lt;script&gt;alert(1)&lt;/script&gt; plain text.', $content);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $content);
        $this->assertStringContainsString('"@type":"FAQPage"', $content);
        $this->assertStringContainsString('application/ld+json', $content);
    }
}
