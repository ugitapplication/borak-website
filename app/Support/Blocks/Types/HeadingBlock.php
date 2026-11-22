<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Heading — a single section heading. Plain text only; the level and
 * alignment are author choices, the copy is always escaped on output.
 */
final class HeadingBlock extends Block
{
    public function type(): string
    {
        return 'heading';
    }

    public function label(): string
    {
        return 'Heading';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A section heading with a level and alignment.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBars3;
    }

    public function defaultConfig(): array
    {
        return [
            'text' => 'Add a heading here.',
            'level' => 'h2',
            'align' => 'left',
        ];
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:180'],
            'level' => ['required', 'string', Rule::in(['h2', 'h3', 'h4'])],
            'align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('text')
                ->label('Heading text')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Select::make('level')
                ->label('Heading level')
                ->options(['h2' => 'Heading 2', 'h3' => 'Heading 3', 'h4' => 'Heading 4'])
                ->default('h2')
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
        $text = trim((string) ($config['text'] ?? ''));

        return $text !== '' ? $text : null;
    }
}
