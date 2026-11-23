<?php

namespace Tests\Feature\Blocks;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Pages\PageContentRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BlockValidationTest extends TestCase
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

    public function test_hero_accepts_a_minimal_configuration(): void
    {
        $validated = $this->block('hero')->validatedConfig([
            'heading' => 'A development above the ordinary',
        ]);

        $this->assertSame('A development above the ordinary', $validated['heading']);
        $this->assertSame('left', $validated['align']);
    }

    public function test_hero_requires_a_heading(): void
    {
        $errors = $this->validationErrors('hero', ['heading' => '']);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_hero_rejects_unknown_configuration_keys(): void
    {
        $errors = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'subtitle' => 'Not a known option',
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_hero_rejects_a_lone_call_to_action_half_pair(): void
    {
        $labelOnly = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'cta_label' => 'Enquire',
        ]);
        $urlOnly = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'cta_url' => '/contact',
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $labelOnly);
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $urlOnly);
    }

    public function test_hero_rejects_a_lone_second_call_to_action_half_pair(): void
    {
        $labelOnly = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'secondary_cta_label' => 'For landowners',
        ]);
        $urlOnly = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'secondary_cta_url' => '/contact',
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $labelOnly);
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $urlOnly);
    }

    public function test_hero_accepts_a_complete_second_call_to_action(): void
    {
        $validated = $this->block('hero')->validatedConfig([
            'heading' => 'Hello',
            'secondary_cta_label' => 'For landowners',
            'secondary_cta_url' => '/contact',
        ]);

        $this->assertSame('For landowners', $validated['secondary_cta_label']);
        $this->assertSame('/contact', $validated['secondary_cta_url']);
    }

    public function test_hero_rejects_an_unknown_spotlight_project(): void
    {
        $errors = $this->validationErrors('hero', [
            'heading' => 'Hello',
            'spotlight_project_id' => 999999,
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_hero_accepts_a_spotlight_project(): void
    {
        $project = Project::factory()->published()->create();

        $validated = $this->block('hero')->validatedConfig([
            'heading' => 'Hello',
            'spotlight_project_id' => $project->id,
        ]);

        $this->assertSame($project->id, $validated['spotlight_project_id']);
    }

    public function test_hero_rejects_scriptable_button_urls(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'vbscript:x', '//evil.test/x'] as $url) {
            $errors = $this->validationErrors('hero', [
                'heading' => 'Hello',
                'cta_label' => 'Enquire',
                'cta_url' => $url,
            ]);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors, "URL must be rejected: {$url}");
        }

        $validated = $this->block('hero')->validatedConfig([
            'heading' => 'Hello',
            'cta_label' => 'Enquire',
            'cta_url' => '/contact',
        ]);

        $this->assertSame('/contact', $validated['cta_url']);
    }

    public function test_hero_image_must_exist_be_public_and_be_an_image(): void
    {
        $private = Media::factory()->create(['visibility' => Media::VISIBILITY_PRIVATE]);
        $document = Media::factory()->public()->document()->create();
        $trashed = Media::factory()->public()->trashed()->create();

        foreach ([$private->id, $document->id, $trashed->id, 999999] as $mediaId) {
            $errors = $this->validationErrors('hero', [
                'heading' => 'Hello',
                'background_media_id' => $mediaId,
            ]);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors, "Media id must be rejected: {$mediaId}");
        }

        $publicImage = Media::factory()->public()->create();

        $validated = $this->block('hero')->validatedConfig([
            'heading' => 'Hello',
            'background_media_id' => $publicImage->id,
        ]);

        $this->assertSame($publicImage->id, $validated['background_media_id']);
    }

    public function test_rich_text_requires_visible_text(): void
    {
        $errors = $this->validationErrors('rich_text', ['content' => '<p></p>']);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);

        $scriptOnly = $this->validationErrors('rich_text', ['content' => '<script>alert(1)</script>']);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $scriptOnly);
    }

    public function test_rich_text_rejects_unknown_keys(): void
    {
        $errors = $this->validationErrors('rich_text', [
            'content' => '<p>Body copy</p>',
            'full_width' => true,
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_rich_text_rejects_malformed_embedded_media(): void
    {
        $errors = $this->validationErrors('rich_text', [
            'content' => '<p>Body</p><img data-media-id="not-a-number">',
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_project_grid_requires_at_least_one_project(): void
    {
        $errors = $this->validationErrors('project_grid', ['project_ids' => []]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_project_grid_rejects_duplicate_projects(): void
    {
        $project = Project::factory()->published()->create();

        $errors = $this->validationErrors('project_grid', [
            'project_ids' => [$project->id, $project->id],
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_project_grid_rejects_missing_and_soft_deleted_projects(): void
    {
        $deleted = Project::factory()->published()->create();
        $deleted->delete();

        foreach ([$deleted->id, 999999] as $id) {
            $errors = $this->validationErrors('project_grid', [
                'project_ids' => [$id],
            ]);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
        }
    }

    public function test_project_grid_rejects_invalid_display_options(): void
    {
        $project = Project::factory()->published()->create();

        $badColumns = $this->validationErrors('project_grid', [
            'project_ids' => [$project->id],
            'columns' => 5,
        ]);

        $tooMany = $this->validationErrors('project_grid', [
            'project_ids' => [$project->id],
            'limit' => 13,
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $badColumns);
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $tooMany);
    }

    public function test_statistics_enforces_strict_row_shape(): void
    {
        $valid = $this->block('statistics')->validatedConfig([
            'items' => [
                ['label' => 'Units delivered', 'value' => '1,200+'],
            ],
        ]);

        $this->assertCount(1, $valid['items']);

        $sevenRows = array_fill(0, 7, ['label' => 'Label', 'value' => '1']);

        $tooMany = $this->validationErrors('statistics', ['items' => $sevenRows]);
        $extraKey = $this->validationErrors('statistics', [
            'items' => [['label' => 'A', 'value' => '1', 'note' => 'x']],
        ]);
        $missingValue = $this->validationErrors('statistics', [
            'items' => [['label' => 'A']],
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $tooMany);
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $extraKey);
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $missingValue);
    }

    public function test_cta_url_must_be_public_facing(): void
    {
        foreach (['javascript:alert(1)', 'data:text/plain,hi', 'ftp://example.com/x', '//example.com'] as $url) {
            $errors = $this->validationErrors('cta', [
                'heading' => 'Talk to us',
                'button_label' => 'Contact',
                'button_url' => $url,
            ]);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors, "URL must be rejected: {$url}");
        }

        foreach (['/contact', 'https://borak.com.bd/contact', 'mailto:hello@borak.com.bd', 'tel:+8801700000000'] as $url) {
            $validated = $this->block('cta')->validatedConfig([
                'heading' => 'Talk to us',
                'button_label' => 'Contact',
                'button_url' => $url,
            ]);

            $this->assertSame($url, $validated['button_url']);
        }
    }

    public function test_gallery_requires_public_images_and_preserves_order(): void
    {
        $first = Media::factory()->public()->create();
        $second = Media::factory()->public()->create();

        $validated = $this->block('gallery')->validatedConfig([
            'images' => [
                ['media_id' => $second->id],
                ['media_id' => $first->id],
            ],
        ]);

        $this->assertSame(
            [$second->id, $first->id],
            $this->block('gallery')->mediaIds($validated),
        );

        $private = Media::factory()->create();
        $document = Media::factory()->public()->document()->create();

        foreach ([[$private->id], [$document->id], [999999]] as $ids) {
            $errors = $this->validationErrors('gallery', [
                'images' => array_map(fn (int $id): array => ['media_id' => $id], $ids),
            ]);

            $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
        }

        $empty = $this->validationErrors('gallery', ['images' => []]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $empty);
    }

    public function test_rich_text_summary_handles_the_raw_prosemirror_state(): void
    {
        // The Builder's item header calls summary() with the raw item state,
        // where RichEditor content is still a ProseMirror document (an
        // array) — not the dehydrated HTML string.
        $richText = $this->block('rich_text');

        $doc = [
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        ['type' => 'text', 'text' => 'Acquisition of '],
                        ['type' => 'text', 'text' => 'the land parcel'],
                    ],
                ],
            ],
        ];

        $this->assertSame('Acquisition of the land parcel', $richText->summary(['content' => $doc]));
        $this->assertNull($richText->summary(['content' => ['type' => 'doc', 'content' => []]]));
        $this->assertSame('Some heading', $richText->summary(['content' => '<h2>Some heading</h2>']));
    }

    public function test_timeline_accepts_a_minimal_configuration(): void
    {
        $validated = $this->block('timeline')->validatedConfig([
            'heading' => 'Our history.',
        ]);

        $this->assertSame('Our history.', $validated['heading']);
        $this->assertSame([], $validated['items']);
    }

    public function test_timeline_rejects_an_item_without_a_year_or_title(): void
    {
        $errors = $this->validationErrors('timeline', [
            'heading' => 'Our history.',
            'items' => [['title' => 'No year']],
        ]);

        // validatedConfig collapses every rule error under the single
        // validation key; the field name never surfaces.
        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_timeline_rejects_unknown_configuration_keys(): void
    {
        $errors = $this->validationErrors('timeline', [
            'heading' => 'Hello',
            'subtitle' => 'Not a known option',
        ]);

        $this->assertArrayHasKey(Block::VALIDATION_KEY, $errors);
    }

    public function test_validated_configuration_applies_defaults_without_inventing_content(): void
    {
        $hero = $this->block('hero')->validatedConfig(['heading' => 'Welcome']);

        $this->assertSame('left', $hero['align']);
        $this->assertNull($hero['eyebrow']);
        $this->assertNull($hero['cta_url']);
    }

    public function test_stored_config_with_a_future_schema_version_is_skipped(): void
    {
        // schema_version 2 exceeds the supported version: the registry's
        // BlockRenderer treats it as unrenderable rather than guessing.
        $block = new PageBlock;
        $block->forceFill([
            'block_type' => 'hero',
            'sort_order' => 0,
            'schema_version' => 99,
            'config' => ['heading' => 'Should not render'],
            'is_enabled' => true,
        ]);

        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);
        $page->setRelation('blocks', collect([$block]));

        $html = PageContentRenderer::render($page);

        $this->assertStringNotContainsString('Should not render', (string) $html);
    }
}
