<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Documents\PageDocumentValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VE2DocumentValidatorTest extends TestCase
{
    use RefreshDatabase;

    private function validator(): PageDocumentValidator
    {
        return new PageDocumentValidator(app(BlockRegistry::class));
    }

    private function block(string $uuid, string $type = 'cta', ?string $parentUuid = null, int $sortOrder = 0): array
    {
        return [
            'uuid' => $uuid,
            'parent_uuid' => $parentUuid,
            'block_type' => $type,
            'sort_order' => $sortOrder,
            'config' => ['heading' => 'Test', 'button_label' => 'Go', 'button_url' => '/contact'],
        ];
    }

    public function test_valid_document_passes_validation(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $blocks = [
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'cta', null, 0),
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa02', 'cta', null, 1),
        ];

        $this->validator()->validateDocument($page, $blocks);

        $this->assertTrue(true);
    }

    public function test_unknown_block_type_is_rejected(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $blocks = [
            array_merge($this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['block_type' => 'evil_type']),
        ];

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_duplicate_uuid_is_rejected(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $blocks = [
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ];

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_unknown_parent_uuid_is_rejected(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $blocks = [
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'cta', '00000000-0000-0000-0000-000000000000'),
        ];

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_cycle_detection_rejects_self_reference(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $uuid = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01';

        $blocks = [
            array_merge($this->block($uuid, 'cta', $uuid)),
        ];

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_cycle_detection_rejects_indirect_cycle(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $blocks = [
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', 'cta', 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa02'),
            $this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa02', 'cta', 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ];

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_max_nesting_depth_is_enforced(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        // Build a chain of 8 levels (depth 0..7 = 8 levels, exceeding max 6)
        $blocks = [];
        $parentUuid = null;

        for ($i = 0; $i < 8; $i++) {
            $uuid = sprintf('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa%02d', $i);
            $blocks[] = $this->block($uuid, 'cta', $parentUuid, $i);
            $parentUuid = $uuid;
        }

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_max_node_count_is_enforced(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $maxNodes = (int) config('pages.visual_editor.max_total_nodes', 200);
        $blocks = [];

        for ($i = 0; $i < $maxNodes + 1; $i++) {
            $uuid = sprintf('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa%03d', $i);
            $blocks[] = $this->block($uuid, 'cta', null, $i);
        }

        $this->expectException(ValidationException::class);

        $this->validator()->validateDocument($page, $blocks);
    }

    public function test_document_at_max_depth_passes(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $maxDepth = (int) config('pages.visual_editor.max_nesting_depth', 6);
        $blocks = [];
        $parentUuid = null;

        for ($i = 0; $i <= $maxDepth; $i++) {
            $uuid = sprintf('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa%02d', $i);
            $blocks[] = $this->block($uuid, 'cta', $parentUuid, $i);
            $parentUuid = $uuid;
        }

        // Depth of root is 0, deepest is maxDepth. This should pass.
        $this->validator()->validateDocument($page, $blocks);

        $this->assertTrue(true);
    }

    public function test_empty_document_passes(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        $this->validator()->validateDocument($page, []);

        $this->assertTrue(true);
    }

    public function test_validate_block_payload_rejects_unknown_type(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validateBlockPayload('nonexistent_type', ['heading' => 'Test']);
    }

    public function test_validate_block_payload_returns_validated_config(): void
    {
        $result = $this->validator()->validateBlockPayload('cta', [
            'heading' => 'Test',
            'button_label' => 'Go',
            'button_url' => '/contact',
        ]);

        $this->assertArrayHasKey('config', $result);
        $this->assertSame('Test', $result['config']['heading']);
    }

    public function test_invalid_block_config_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validateBlockPayload('cta', [
            'heading' => '',
            'button_label' => 'Go',
            'button_url' => '/contact',
        ]);
    }

    public function test_block_validation_key_is_used(): void
    {
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS]);

        try {
            $this->validator()->validateDocument($page, [
                array_merge($this->block('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['block_type' => 'evil_type']),
            ]);

            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey(Block::VALIDATION_KEY, $e->errors());
        }
    }
}
