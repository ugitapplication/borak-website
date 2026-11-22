<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Button Group — one to three links in a row. The first link is styled
 * as the primary action; the rest use the outline style.
 */
final class ButtonGroupBlock extends Block
{
    public function type(): string
    {
        return 'button_group';
    }

    public function label(): string
    {
        return 'Button Group';
    }

    public function category(): string
    {
        return 'Conversion';
    }

    public function description(): string
    {
        return 'A row of up to three link buttons.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquares2x2;
    }

    public function defaultConfig(): array
    {
        return [
            'buttons' => [
                ['label' => 'Learn more', 'url' => '/contact'],
            ],
            'align' => 'left',
        ];
    }

    public function rules(): array
    {
        return [
            'buttons' => ['required', 'array', 'min:1', 'max:3'],
            'buttons.*' => ['array:label,url'],
            'buttons.*.label' => ['required', 'string', 'max:60'],
            'buttons.*.url' => ['required', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Repeater::make('buttons')
                ->label('Buttons')
                ->schema([
                    TextInput::make('label')
                        ->label('Button label')
                        ->required()
                        ->maxLength(60),
                    TextInput::make('url')
                        ->label('Button URL')
                        ->required()
                        ->maxLength(255)
                        ->helperText('http(s), mailto, tel, or a root-relative path.'),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(3)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? $state['label'] : null)
                ->columnSpanFull(),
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
        $count = count((array) ($config['buttons'] ?? []));

        return $count > 0 ? $count.' button'.($count === 1 ? '' : 's') : null;
    }
}
