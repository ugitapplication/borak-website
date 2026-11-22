<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Column — a single column inside a Columns block. It holds any child
 * blocks and carries no content of its own.
 *
 * Note: the block has no required configuration of its own. It keeps a
 * single optional `align` key instead of an empty ruleset, because the
 * registry contract requires every registered block to declare at least
 * one validation rule (BlockRegistryTest asserts non-empty rules).
 * `validatedConfig` itself handles an empty ruleset, but the nullable
 * key keeps the contract test green without changing behaviour.
 */
final class ColumnBlock extends Block
{
    public function type(): string
    {
        return 'column';
    }

    public function label(): string
    {
        return 'Column';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'A single column inside a Columns block. Holds any blocks.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleGroup;
    }

    public function isContainer(): bool
    {
        return true;
    }

    public function defaultConfig(): array
    {
        return [
            'align' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'align' => ['nullable', 'string', Rule::in(['left', 'center', 'right'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('align')
                ->label('Content alignment')
                ->helperText('Optional alignment for the content inside this column. Leave blank for the default.')
                ->options(['left' => 'Left', 'center' => 'Centered', 'right' => 'Right'])
                ->native(false),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Column';
    }
}
