<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Icon — a small inline icon from a fixed set, with an optional label.
 * Icons are rendered from inline SVG in the Blade partial; no external
 * assets and no author-supplied markup are involved.
 */
final class IconBlock extends Block
{
    public function type(): string
    {
        return 'icon';
    }

    public function label(): string
    {
        return 'Icon';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A small icon with an optional label.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedStar;
    }

    public function defaultConfig(): array
    {
        return [
            'icon' => 'check',
            'label' => null,
            'size' => 'medium',
        ];
    }

    public function rules(): array
    {
        return [
            'icon' => ['required', 'string', Rule::in(['check', 'star', 'phone', 'mail', 'pin', 'clock', 'shield', 'leaf'])],
            'label' => ['nullable', 'string', 'max:120'],
            'size' => ['required', 'string', Rule::in(['small', 'medium', 'large'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('icon')
                ->label('Icon')
                ->options([
                    'check' => 'Check mark',
                    'star' => 'Star',
                    'phone' => 'Phone',
                    'mail' => 'Mail',
                    'pin' => 'Location pin',
                    'clock' => 'Clock',
                    'shield' => 'Shield',
                    'leaf' => 'Leaf',
                ])
                ->default('check')
                ->native(false)
                ->required(),
            TextInput::make('label')
                ->label('Label')
                ->helperText('Optional short text shown next to the icon.')
                ->maxLength(120)
                ->columnSpanFull(),
            Select::make('size')
                ->label('Size')
                ->options(['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'])
                ->default('medium')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        $label = trim((string) ($config['label'] ?? ''));

        return $label !== '' ? $label : 'Icon ('.(string) ($config['icon'] ?? 'check').')';
    }
}
