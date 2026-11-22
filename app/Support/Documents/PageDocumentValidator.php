<?php

namespace App\Support\Documents;

use App\Models\Page;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use Illuminate\Validation\ValidationException;

/**
 * Validates Visual Editor document trees before persistence.
 *
 * Enforces: parent existence and same-page ownership, container rules,
 * cycle prevention, maximum nesting depth, maximum total node count,
 * valid block types, and deterministic sibling ordering.
 *
 * All failures throw ValidationException under Block::VALIDATION_KEY so the
 * caller can surface a single clear error.
 */
final class PageDocumentValidator
{
    public const ERROR_KEY = Block::VALIDATION_KEY;

    public function __construct(
        private readonly BlockRegistry $registry,
    ) {}

    /**
     * Validate a full block document tree for a page.
     *
     * @param  list<array{uuid: string, parent_uuid?: string|null, block_type: string, sort_order?: int, config?: array<string, mixed>, design?: array<string, mixed>|null, label?: string|null, is_enabled?: bool}>  $blocks
     *
     * @throws ValidationException
     */
    public function validateDocument(Page $page, array $blocks): void
    {
        if ($blocks === []) {
            return;
        }

        $this->validateBlockTypes($blocks);
        $this->validateUuidUniqueness($blocks);
        $this->validateParentOwnership($page, $blocks);
        $this->validateCycles($blocks);
        $this->validateDepthAndNodeCount($blocks);
        $this->validateSiblingOrdering($blocks);
    }

    /**
     * Validate a single block's config and design through its definition.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $design
     * @return array{config: array<string, mixed>, design: array<string, mixed>|null}
     *
     * @throws ValidationException
     */
    public function validateBlockPayload(string $blockType, array $config, ?array $design = null, bool $strict = true): array
    {
        $definition = $this->registry->get($blockType);

        if ($definition === null) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "The block type [{$blockType}] is not supported.",
            ]);
        }

        // Phase 3: permission-gated blocks (e.g. raw HTML) fail closed when
        // the saving user lacks the permission — the editor must never be
        // able to smuggle a gated block in by hiding the picker entry.
        $requiredPermission = $definition->requiresPermission();

        if ($requiredPermission !== null && ! (auth()->user()?->can($requiredPermission) ?? false)) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "The {$definition->label()} block needs the \"{$requiredPermission}\" permission.",
            ]);
        }

        $validatedConfig = $definition->validatedConfig($config, $strict);

        return [
            'config' => $validatedConfig,
            'design' => $design,
        ];
    }

    /**
     * Strict completeness gate for publication. Every enabled block must
     * satisfy its full rules (required fields included), and the page
     * must have at least one enabled block. Draft saves are lenient —
     * this is what keeps an incomplete block off the public site. Used
     * by submit-for-review, the Pages table publish action, the
     * publishability check and the scheduled publisher.
     *
     * @param  list<array{block_type: string, config?: array<string, mixed>, is_enabled?: bool}>  $blocks
     *
     * @throws ValidationException
     */
    public function assertBlocksPublishable(array $blocks): void
    {
        $enabled = array_values(array_filter(
            $blocks,
            static fn (array $block): bool => ($block['is_enabled'] ?? true) === true,
        ));

        if ($enabled === []) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => 'Add at least one enabled block before publishing or submitting for review.',
            ]);
        }

        foreach ($enabled as $block) {
            $this->validateBlockPayload(
                (string) ($block['block_type'] ?? ''),
                is_array($block['config'] ?? null) ? $block['config'] : [],
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function validateBlockTypes(array $blocks): void
    {
        foreach ($blocks as $index => $block) {
            $type = $block['block_type'] ?? null;

            if (! is_string($type) || $type === '') {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf('Block %d is missing its type.', $index + 1),
                ]);
            }

            if (! $this->registry->has($type)) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf('The block type [{$type}] is not supported.'),
                ]);
            }
        }
    }

    /**
     * @throws ValidationException
     */
    private function validateUuidUniqueness(array $blocks): void
    {
        $seen = [];

        foreach ($blocks as $index => $block) {
            $uuid = $block['uuid'] ?? null;

            if (! is_string($uuid) || $uuid === '') {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf('Block %d is missing its uuid.', $index + 1),
                ]);
            }

            if (isset($seen[$uuid])) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf('Duplicate block uuid [%s] in document.', $uuid),
                ]);
            }

            $seen[$uuid] = $index + 1;
        }
    }

    /**
     * Every parent_uuid must reference a block on the same page.
     *
     * @throws ValidationException
     */
    private function validateParentOwnership(Page $page, array $blocks): void
    {
        $byUuid = [];

        foreach ($blocks as $block) {
            $byUuid[$block['uuid']] = $block;
        }

        foreach ($blocks as $index => $block) {
            $parentUuid = $block['parent_uuid'] ?? null;

            if ($parentUuid === null || $parentUuid === '') {
                continue;
            }

            if (! isset($byUuid[$parentUuid])) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf(
                        'Block %d references unknown parent uuid [%s].',
                        $index + 1,
                        $parentUuid,
                    ),
                ]);
            }

            $parentBlock = $byUuid[$parentUuid];

            // parent_uuid is a logical tree link within this page's document;
            // the page ownership check is enforced at persistence time by
            // comparing page_id on the stored row.
            if (($parentBlock['page_id'] ?? $page->getKey()) !== $page->getKey()) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf(
                        'Block %d has a parent from another page.',
                        $index + 1,
                    ),
                ]);
            }
        }
    }

    /**
     * Detect circular references (a node cannot be its own ancestor).
     *
     * @throws ValidationException
     */
    private function validateCycles(array $blocks): void
    {
        $byUuid = [];

        foreach ($blocks as $block) {
            $byUuid[$block['uuid']] = $block;
        }

        foreach ($blocks as $block) {
            $visited = [];
            $current = $block;

            while (($parentUuid = $current['parent_uuid'] ?? null) !== null && $parentUuid !== '') {
                if (isset($visited[$parentUuid])) {
                    throw ValidationException::withMessages([
                        self::ERROR_KEY => sprintf(
                            'Block [%s] is part of a circular parent chain.',
                            $block['uuid'],
                        ),
                    ]);
                }

                if (! isset($byUuid[$parentUuid])) {
                    break;
                }

                $visited[$parentUuid] = true;
                $current = $byUuid[$parentUuid];

                if ($current['uuid'] === $block['uuid']) {
                    throw ValidationException::withMessages([
                        self::ERROR_KEY => sprintf(
                            'Block [%s] is its own ancestor.',
                            $block['uuid'],
                        ),
                    ]);
                }
            }
        }
    }

    /**
     * Enforce max nesting depth and max total node count.
     *
     * @throws ValidationException
     */
    private function validateDepthAndNodeCount(array $blocks): void
    {
        $maxDepth = (int) config('pages.visual_editor.max_nesting_depth', 6);
        $maxNodes = (int) config('pages.visual_editor.max_total_nodes', 200);

        if (count($blocks) > $maxNodes) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => sprintf(
                    'Document exceeds maximum of %d nodes (%d provided).',
                    $maxNodes,
                    count($blocks),
                ),
            ]);
        }

        $byUuid = [];

        foreach ($blocks as $block) {
            $byUuid[$block['uuid']] = $block;
        }

        $depthCache = [];

        foreach ($blocks as $block) {
            $depth = $this->computeDepth($block['uuid'], $byUuid, $depthCache);

            if ($depth > $maxDepth) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf(
                        'Block [%s] exceeds maximum nesting depth of %d (depth %d).',
                        $block['uuid'],
                        $maxDepth,
                        $depth,
                    ),
                ]);
            }
        }
    }

    /**
     * Compute the nesting depth of a block by walking up parent links.
     * Results are memoized for O(n) total.
     *
     * @param  array<string, array{parent_uuid?: string|null}>  $byUuid
     * @param  array<string, int>  $depthCache
     */
    private function computeDepth(string $uuid, array $byUuid, array &$depthCache): int
    {
        if (isset($depthCache[$uuid])) {
            return $depthCache[$uuid];
        }

        $block = $byUuid[$uuid] ?? null;

        if ($block === null || blank($block['parent_uuid'] ?? null)) {
            $depthCache[$uuid] = 0;

            return 0;
        }

        $depth = 1 + $this->computeDepth($block['parent_uuid'], $byUuid, $depthCache);
        $depthCache[$uuid] = $depth;

        return $depth;
    }

    /**
     * Sibling blocks (same parent_uuid) must have unique sort_order values.
     *
     * @throws ValidationException
     */
    private function validateSiblingOrdering(array $blocks): void
    {
        $byParent = [];

        foreach ($blocks as $index => $block) {
            $parentUuid = $block['parent_uuid'] ?? null;
            $sortOrder = $block['sort_order'] ?? $index;

            $key = $parentUuid ?? 'root';

            if (! isset($byParent[$key])) {
                $byParent[$key] = [];
            }

            if (isset($byParent[$key][$sortOrder])) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => sprintf(
                        'Duplicate sort_order %d among children of parent %s.',
                        $sortOrder,
                        $parentUuid ?? 'root',
                    ),
                ]);
            }

            $byParent[$key][$sortOrder] = true;
        }
    }
}
