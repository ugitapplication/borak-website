<?php

namespace App\Support\Blocks;

use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Pages\HomepageSections;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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
 *
 * Builds a nested tree from `parent_uuid` and renders recursively. Root
 * blocks have `parent_uuid IS NULL`. Child blocks are nested under their
 * parent. Container blocks (isContainer()) render their children through
 * `childWrapperView()` or inline.
 */
final class BlockRenderer
{
    /**
     * Maximum nesting depth enforced at render time as a last line of
     * defense against malformed or adversarial stored trees.
     */
    public const MAX_RENDER_DEPTH = 6;

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly PageRenderCache $renderCache,
    ) {}

    /**
     * @param  Collection<int, PageBlock>|null  $blocks  Explicit block set
     *                                                   (e.g. an unsaved preview snapshot). When null the page's
     *                                                   persisted, enabled blocks are used.
     */
    public function render(Page $page, ?Collection $blocks = null): HtmlString
    {
        // Explicit block sets (preview snapshots) are never cached: they
        // are unsaved drafts, and caching them could serve one editor's
        // draft to another request.
        if ($blocks !== null) {
            return $this->renderUncached($page, $blocks);
        }

        // Persisted pages render through the cache. The key changes on
        // any page/block update and on publish (see PageRenderCache), so
        // a republish can never serve the previous revision.
        $html = Cache::rememberForever(
            $this->renderCache->keyFor($page),
            fn (): string => (string) $this->renderUncached($page, null),
        );

        return new HtmlString($html);
    }

    /**
     * Render the homepage's sections in the fixed registry order
     * (HomepageSections), not the editor's block order.
     *
     * Persisted pages render through the same page cache as every other
     * block page: the key changes on any block update, so toggling a
     * section or editing its content can never serve stale HTML. Unsaved
     * preview snapshots (a Page without an id) render uncached, like any
     * explicit block set — caching them could serve one editor's draft
     * to another request.
     */
    public function renderHomepage(Page $page): HtmlString
    {
        $sections = HomepageSections::resolve($page);

        if (! $page->exists) {
            return $this->renderUncached($page, $sections, true);
        }

        $html = Cache::rememberForever(
            $this->renderCache->keyFor($page),
            fn (): string => (string) $this->renderUncached($page, $sections, true),
        );

        return new HtmlString($html);
    }

    private function renderUncached(Page $page, ?Collection $blocks, bool $preserveOrder = false): HtmlString
    {
        $tree = $this->buildTree($page, $blocks, $preserveOrder);

        $html = '';

        foreach ($tree as $root) {
            $blockHtml = $this->renderBlock($page, $root, 0);

            if ($blockHtml !== null) {
                $html .= $blockHtml;
            }
        }

        return new HtmlString($html);
    }

    /**
     * Build a nested block tree indexed by root blocks.
     *
     * Roots normally render in editor order (sort_order). When
     * $preserveOrder is true the caller has already ordered the roots —
     * the homepage's fixed section order — and re-sorting them here
     * would undo it. Children inside a container always keep editor
     * order either way.
     *
     * @return Collection<int, PageBlock> Root blocks with children loaded via
     *                                    the `children` relationship (eager-loaded where possible).
     */
    private function buildTree(Page $page, ?Collection $blocks, bool $preserveOrder = false): Collection
    {
        $source = $blocks ?? $page->blocks;

        if ($source === null || ! $source instanceof Collection) {
            $source = $page->blocks()->where('is_enabled', true)->get();
        }

        $blocksByUuid = $source->keyBy('uuid');
        $roots = new Collection;
        $linked = [];

        foreach ($source as $block) {
            if (! (bool) $block->is_enabled) {
                continue;
            }

            $parentUuid = $block->parent_uuid;

            if ($parentUuid === null || $parentUuid === '') {
                $roots->push($block);

                continue;
            }

            $parent = $blocksByUuid->get($parentUuid);

            if ($parent === null) {
                // Orphaned child: fail closed — skip rendering rather than
                // promoting to root (which could change layout).
                Log::warning('BlockRenderer: orphaned block skipped', [
                    'block_id' => $block->id,
                    'page_id' => $page->id,
                    'block_uuid' => $block->uuid,
                    'parent_uuid' => $parentUuid,
                ]);

                continue;
            }

            // Attach child to parent using a dynamic attribute so the
            // renderer can traverse without additional queries.
            $linked[$parent->uuid][] = $block;
        }

        $this->attachChildren($roots, $linked);

        return $preserveOrder ? $roots->values() : $roots->sortBy('sort_order')->values();
    }

    /**
     * Recursively attach children to their parent blocks.
     *
     * @param  Collection<int, PageBlock>  $parents
     * @param  array<string, array<int, PageBlock>>  $linked  uuid => children
     */
    private function attachChildren(Collection $parents, array &$linked): void
    {
        foreach ($parents as $parent) {
            $uuid = $parent->uuid;

            if (isset($linked[$uuid])) {
                $children = collect($linked[$uuid])
                    ->sortBy('sort_order')
                    ->values();

                $this->attachChildren($children, $linked);

                $parent->setRelation('children', $children);
            }
        }
    }

    /**
     * @param  int  $depth  Current nesting depth (0 = root)
     */
    private function renderBlock(Page $page, PageBlock $block, int $depth): ?string
    {
        if ($depth > self::MAX_RENDER_DEPTH) {
            Log::warning('BlockRenderer: maximum render depth exceeded', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
                'depth' => $depth,
            ]);

            return null;
        }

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

        $children = $block->relationLoaded('children')
            ? $block->children
            : new Collection;

        // Enforce container rules at render time (defense in depth).
        if ($definition->isContainer()) {
            $allowed = $definition->allowedChildTypes();
            $max = $definition->maxChildCount();

            foreach ($children as $child) {
                if ($allowed !== [] && ! in_array($child->block_type, $allowed, true)) {
                    Log::warning('BlockRenderer: disallowed child type skipped', [
                        'parent_block_id' => $block->id,
                        'parent_block_type' => $block->block_type,
                        'child_block_id' => $child->id,
                        'child_block_type' => $child->block_type,
                    ]);

                    continue;
                }
            }

            if ($max > 0 && $children->count() > $max) {
                Log::warning('BlockRenderer: child count exceeds maximum', [
                    'parent_block_id' => $block->id,
                    'parent_block_type' => $block->block_type,
                    'child_count' => $children->count(),
                    'max_child_count' => $max,
                ]);
            }
        } elseif ($children->count() > 0) {
            // Non-container blocks should not have children; skip them to
            // fail closed.
            Log::warning('BlockRenderer: non-container block has children, skipping', [
                'block_id' => $block->id,
                'page_id' => $page->id,
                'block_type' => $block->block_type,
            ]);

            return null;
        }

        $renderedChildren = '';

        if ($children->count() > 0) {
            foreach ($children as $child) {
                $childHtml = $this->renderBlock($page, $child, $depth + 1);

                if ($childHtml !== null) {
                    $renderedChildren .= $childHtml;
                }
            }
        }

        try {
            if ($definition->isContainer() && $definition->childWrapperView() !== null) {
                return view($definition->childWrapperView(), [
                    'config' => $config,
                    'block' => $block,
                    'page' => $page,
                    'children' => new HtmlString($renderedChildren),
                ])->render();
            }

            return view($definition->view(), [
                'config' => $config,
                'block' => $block,
                'page' => $page,
                'children' => new HtmlString($renderedChildren),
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
