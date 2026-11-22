<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Group — a container block that groups any child blocks inside a <div>
 * with a background and padding. Lighter than a Section: no anchor id
 * and no dark background.
 */
final class GroupBlock extends Block
{
    public function type(): string
    {
        return 'group';
    }

    public function label(): string
    {
        return 'Group';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'A container grouping any blocks, with a background and padding.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquares;
    }

    public function isContainer(): bool
    {
        return true;
    }

    public function defaultConfig(): array
    {
        return [
            'background' => 'none',
            'padding' => 'medium',
        ];
    }

    public function rules(): array
    {
        return [
            'background' => ['required', 'string', Rule::in(['none', 'light'])],
            'padding' => ['required', 'string', Rule::in(['small', 'medium', 'large'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('background')
                ->label('Background')
                ->options(['none' => 'None', 'light' => 'Light'])
                ->default('none')
                ->native(false)
                ->required(),
            Select::make('padding')
                ->label('Padding')
                ->options(['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'])
                ->default('medium')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Group ('.(string) ($config['background'] ?? 'none').')';
    }
}
