<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Spacer — an empty vertical gap of a chosen height in pixels.
 * The height is a validated integer, so the inline style it renders
 * can only ever contain a number.
 */
final class SpacerBlock extends Block
{
    public function type(): string
    {
        return 'spacer';
    }

    public function label(): string
    {
        return 'Spacer';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'An empty vertical gap of a chosen height.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquare;
    }

    public function defaultConfig(): array
    {
        return [
            'height' => 32,
        ];
    }

    public function rules(): array
    {
        return [
            'height' => ['required', 'integer', 'min:8', 'max:160'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('height')
                ->label('Height in pixels')
                ->numeric()
                ->minValue(8)
                ->maxValue(160)
                ->default(32)
                ->required()
                ->helperText('Empty space, from 8 to 160 pixels tall.'),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Spacer ('.(int) ($config['height'] ?? 32).'px)';
    }
}
