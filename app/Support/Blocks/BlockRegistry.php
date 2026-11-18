<?php

namespace App\Support\Blocks;

use InvalidArgumentException;

/**
 * Central registry of every page-builder block type.
 *
 * Bound as a singleton in the container; populated at boot with the V1
 * block set. Filament resources and Blade views must resolve blocks through
 * the registry — never through type-name conditionals.
 */
final class BlockRegistry
{
    /**
     * @var array<string, Block>
     */
    private array $blocks = [];

    /**
     * @param  iterable<int, Block>  $blocks
     */
    public function __construct(iterable $blocks = [])
    {
        foreach ($blocks as $block) {
            $this->register($block);
        }
    }

    /**
     * @throws InvalidArgumentException when the type is already registered
     */
    public function register(Block $block): void
    {
        $type = $block->type();

        if (isset($this->blocks[$type])) {
            throw new InvalidArgumentException("Block type [{$type}] is already registered.");
        }

        $this->blocks[$type] = $block;
    }

    public function has(string $type): bool
    {
        return isset($this->blocks[$type]);
    }

    public function get(string $type): ?Block
    {
        return $this->blocks[$type] ?? null;
    }

    /**
     * @return array<string, Block>
     */
    public function all(): array
    {
        return $this->blocks;
    }

    /**
     * Blocks grouped by picker category, keyed by category label.
     *
     * @return array<string, array<int, Block>>
     */
    public function grouped(): array
    {
        $grouped = [];

        foreach ($this->blocks as $block) {
            $grouped[$block->category()][] = $block;
        }

        ksort($grouped);

        return $grouped;
    }
}
