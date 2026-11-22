<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Button — a single link styled as a button. The destination must be a
 * public URL; scriptable destinations are rejected at validation.
 */
final class ButtonBlock extends Block
{
    public function type(): string
    {
        return 'button';
    }

    public function label(): string
    {
        return 'Button';
    }

    public function category(): string
    {
        return 'Conversion';
    }

    public function description(): string
    {
        return 'A single link styled as a button.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPaperAirplane;
    }

    public function defaultConfig(): array
    {
        return [
            'label' => 'Learn more',
            'url' => '/contact',
            'variant' => 'primary',
            'align' => 'left',
        ];
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'variant' => ['required', 'string', Rule::in(['primary', 'secondary', 'outline'])],
            'align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('label')
                ->label('Button label')
                ->required()
                ->maxLength(60)
                ->live(onBlur: true)
                ->columnSpanFull(),
            TextInput::make('url')
                ->label('Button URL')
                ->required()
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.')
                ->columnSpanFull(),
            Select::make('variant')
                ->label('Button style')
                ->options(['primary' => 'Primary', 'secondary' => 'Secondary', 'outline' => 'Outline'])
                ->default('primary')
                ->native(false)
                ->required(),
            Select::make('align')
                ->label('Alignment')
                ->options(['left' => 'Left', 'center' => 'Centered', 'right' => 'Right'])
                ->default('left')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        $label = trim((string) ($config['label'] ?? ''));

        return $label !== '' ? $label : null;
    }
}
