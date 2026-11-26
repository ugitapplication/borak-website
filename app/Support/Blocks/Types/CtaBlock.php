<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Call to Action — a focused conversion panel: heading, optional supporting
 * copy and a single button with a validated destination.
 */
final class CtaBlock extends Block
{
    public function type(): string
    {
        return 'cta';
    }

    public function label(): string
    {
        return 'Call to Action';
    }

    public function category(): string
    {
        return 'Conversion';
    }

    public function description(): string
    {
        return 'Heading, short copy and a single button destination.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMegaphone;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a heading here.',
            'description' => null,
            'button_label' => 'Learn more',
            'button_url' => '/contact',
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:300'],
            'button_label' => ['required', 'string', 'max:60'],
            'button_url' => ['required', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(60)
                ->helperText('Optional small label above the heading, e.g. "Contact".')
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('description')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),
            TextInput::make('button_label')
                ->label('Button label')
                ->required()
                ->maxLength(60)
                ->columnSpanFull(),
            TextInput::make('button_url')
                ->label('Button URL')
                ->required()
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }
}
