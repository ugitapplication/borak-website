<?php

namespace App\Support\Blocks;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * The single rendering pipeline for block-based page content.
 *
 * Used by the public renderer AND the authenticated preview — there is no
 * separate preview-only path. Every block passes through the registry and a
 * fresh server-side config validation before its partial is rendered;
 * anything unverifiable is skipped (fail closed).
 */
final class BlockRenderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
    ) {}

    /**
     * @param  Collection<int, PageBlock>|null  $blocks  Explicit block set
     *                                                   (e.g. an unsaved preview snapshot). When null the page's
     *                                                   persisted, enabled blocks are used.
     */
    public function render(Page $page, ?Collection $blocks = null): HtmlString
    {
        $blocks = $this->enabledBlocks($page, $blocks);

        $html = '';

        foreach ($blocks as $block) {
            $blockHtml = $this->renderBlock($page, $block);

            if ($blockHtml !== null) {
                $html .= $blockHtml;
            }
        }

        return new HtmlString($html);
    }

    /**
     * @param  Collection<int, PageBlock>|null  $blocks
     * @return Collection<int, PageBlock>
     */
    private function enabledBlocks(Page $page, ?Collection $blocks): Collection
    {
        if ($blocks !== null) {
            return $blocks
                ->filter(fn (PageBlock $block): bool => (bool) $block->is_enabled)
                ->sortBy('sort_order')
                ->values();
        }

        if ($page->relationLoaded('blocks')) {
            return $page->blocks
                ->filter(fn (PageBlock $block): bool => (bool) $block->is_enabled)
                ->sortBy('sort_order')
                ->values();
        }

        return $page->blocks()
            ->where('is_enabled', true)
            ->get();
    }

    private function renderBlock(Page $page, PageBlock $block): ?string
    {
        $definition = $this->registry->get((string) $block->block_type);

        if ($definition === null) {
            Log::warning('BlockRenderer: skipping unknown block type', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
            ]);

            return null;
        }

        if ((int) $block->schema_version > $definition->schemaVersion()) {
            Log::warning('BlockRenderer: skipping block with unsupported schema version', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
                'schema_version' => $block->schema_version,
                'supported_version' => $definition->schemaVersion(),
            ]);

            return null;
        }

        try {
            $config = $definition->validatedConfig((array) $block->config);
        } catch (ValidationException $e) {
            Log::warning('BlockRenderer: skipping block with invalid stored config', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
                'errors' => $e->errors(),
            ]);

            return null;
        }

        try {
            return view($definition->view(), [
                'config' => $config,
                'block' => $block,
                'page' => $page,
            ])->render();
        } catch (\Throwable $e) {
            Log::error('BlockRenderer: block partial failed', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
