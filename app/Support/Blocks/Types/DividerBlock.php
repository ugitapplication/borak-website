<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Divider — a horizontal rule separating two sections, with a spacing
 * choice that controls the vertical gap around it.
 */
final class DividerBlock extends Block
{
    public function type(): string
    {
        return 'divider';
    }

    public function label(): string
    {
        return 'Divider';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'A horizontal rule with a spacing choice.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedArrowsRightLeft;
    }

    public function defaultConfig(): array
    {
        return [
            'spacing' => 'medium',
        ];
    }

    public function rules(): array
    {
        return [
            'spacing' => ['required', 'string', Rule::in(['small', 'medium', 'large'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('spacing')
                ->label('Spacing')
                ->options(['small' => 'Small gap', 'medium' => 'Medium gap', 'large' => 'Large gap'])
                ->default('medium')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Divider ('.(string) ($config['spacing'] ?? 'medium').')';
    }
}
