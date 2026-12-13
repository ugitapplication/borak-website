<?php

namespace App\Http\Controllers\VisualEditor;

use App\Http\Controllers\Controller;
use App\Support\Blocks\BlockPatternRegistry;
use App\Support\Blocks\BlockRegistry;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Block manifest for the Visual Editor: registered block types with
 * labels, categories and schema versions, plus patterns and starters
 * (insertable sections and whole-page templates). Backend validation
 * rules remain the single source of truth and are not duplicated here.
 */
final class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        abort_unless(Gate::allows(Permissions::PAGES_VIEW), 403);

        $registry = app(BlockRegistry::class);
        $patterns = app(BlockPatternRegistry::class);

        $blocks = array_map(function ($block) use ($registry): array {
            $type = $block->type();
            $definition = $registry->get($type);

            return [
                'type' => $type,
                'label' => $block->label(),
                'category' => $block->category(),
                'description' => $block->description(),
                'schema_version' => $block->schemaVersion(),
                'is_container' => $definition->isContainer(),
                'allowed_child_types' => $definition->allowedChildTypes(),
                'max_child_count' => $definition->maxChildCount(),
                'child_wrapper_view' => $definition->childWrapperView(),
                'view' => $definition->view(),
            ];
        }, $registry->all());

        usort($blocks, fn (array $a, array $b) => strcmp($a['category'] ?? '', $b['category'] ?? ''));

        return response()->json([
            'blocks' => array_values($blocks),
            'patterns' => array_map(
                static fn ($pattern): array => $pattern->toArray(),
                $patterns->patterns(),
            ),
            'starters' => array_map(
                static fn ($pattern): array => $pattern->toArray(),
                $patterns->starters(),
            ),
        ]);
    }
}
