<?php

namespace App\Support\Blocks;

/**
 * A reusable arrangement of blocks an editor can insert in one click.
 *
 * Patterns are data, not code: each entry is a block type plus the config
 * the editor starts from. Every config must validate against the
 * BlockRegistry — patterns never reference media IDs or invented Borak
 * facts; copy is generic placeholder text the editor replaces.
 */
final class BlockPattern
{
    /**
     * @param  array<int, array{type: string, config: array<string, mixed>, children?: array<int, mixed>}>  $blocks
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
        public readonly array $blocks,
        public readonly bool $isStarter = false,
    ) {}

    /**
     * @return array{key: string, label: string, description: string, blocks: array<int, array<string, mixed>>, is_starter: bool}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'description' => $this->description,
            'blocks' => $this->blocks,
            'is_starter' => $this->isStarter,
        ];
    }
}
