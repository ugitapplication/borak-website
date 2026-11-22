<?php

namespace Tests\Feature\Blocks;

use App\Support\Blocks\BlockPatternRegistry;
use App\Support\Blocks\BlockRegistry;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 3: patterns and starters served by the visual editor manifest.
 *
 * Every pattern block — including nested children — must reference a
 * registered block type and pass that block's server-side validation.
 * Patterns never reference media IDs or invented Borak facts.
 */
class Phase3PatternsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    public function test_manifest_includes_patterns_and_starters(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $response = $this->actingAs($editor)
            ->getJson(route('api.visual-editor.manifest'))
            ->assertOk();

        $patterns = $response->json('patterns');
        $starters = $response->json('starters');

        $this->assertNotEmpty($patterns);
        $this->assertNotEmpty($starters);

        $this->assertContains('hero-search', collect($patterns)->pluck('key')->all());
        $this->assertContains('agency-home', collect($starters)->pluck('key')->all());
        $this->assertContains('blank', collect($starters)->pluck('key')->all());
    }

    public function test_every_pattern_block_validates_against_the_registry(): void
    {
        $registry = app(BlockRegistry::class);
        $patterns = app(BlockPatternRegistry::class);

        foreach (array_merge($patterns->patterns(), $patterns->starters()) as $pattern) {
            $this->assertPatternBlocksValid($registry, $pattern->blocks, $pattern->key);
        }
    }

    public function test_starters_are_only_offered_for_empty_pages(): void
    {
        $patterns = app(BlockPatternRegistry::class);

        foreach ($patterns->starters() as $starter) {
            $this->assertTrue($starter->isStarter, "Starter [{$starter->key}] must be flagged as a starter.");
        }

        foreach ($patterns->patterns() as $pattern) {
            $this->assertFalse($pattern->isStarter, "Pattern [{$pattern->key}] must not be flagged as a starter.");
        }
    }

    /**
     * @param  array<int, array{type: string, config: array<string, mixed>, children?: array<int, mixed>}>  $blocks
     */
    private function assertPatternBlocksValid(BlockRegistry $registry, array $blocks, string $patternKey): void
    {
        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? '');
            $definition = $registry->get($type);

            $this->assertNotNull(
                $definition,
                "Pattern [{$patternKey}] references unknown block type [{$type}].",
            );

            try {
                $definition->validatedConfig((array) ($block['config'] ?? []));
            } catch (ValidationException $e) {
                $this->fail("Pattern [{$patternKey}] block [{$type}] failed validation: ".collect($e->errors())->flatten()->implode(' '));
            }

            if (! empty($block['children'])) {
                $this->assertTrue(
                    $definition->isContainer(),
                    "Pattern [{$patternKey}] block [{$type}] has children but is not a container.",
                );

                $this->assertPatternBlocksValid($registry, $block['children'], $patternKey);
            }
        }
    }
}
