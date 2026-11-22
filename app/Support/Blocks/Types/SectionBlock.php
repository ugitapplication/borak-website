<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Section — a container block that groups any child blocks inside a
 * <section> with a background, padding and an optional anchor id.
 */
final class SectionBlock extends Block
{
    public function type(): string
    {
        return 'section';
    }

    public function label(): string
    {
        return 'Section';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'A container section grouping any blocks, with a background and padding.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedWindow;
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
            'anchor_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'background' => ['required', 'string', Rule::in(['none', 'light', 'dark'])],
            'padding' => ['required', 'string', Rule::in(['small', 'medium', 'large'])],
            'anchor_id' => ['nullable', 'string', 'max:60', 'regex:/^[a-z][a-z0-9-]*$/'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Select::make('background')
                ->label('Background')
                ->options(['none' => 'None', 'light' => 'Light', 'dark' => 'Dark'])
                ->default('none')
                ->native(false)
                ->required(),
            Select::make('padding')
                ->label('Padding')
                ->options(['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'])
                ->default('medium')
                ->native(false)
                ->required(),
            TextInput::make('anchor_id')
                ->label('Anchor id')
                ->helperText('Optional link target for this section, for example "about". Lowercase letters, numbers and hyphens only.')
                ->maxLength(60)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $anchor = trim((string) ($config['anchor_id'] ?? ''));

        return $anchor !== '' ? '#'.$anchor : 'Section ('.(string) ($config['background'] ?? 'none').')';
    }
}
