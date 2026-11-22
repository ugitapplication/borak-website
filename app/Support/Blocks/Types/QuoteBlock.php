<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Quote — a block quotation with an optional attribution and source link.
 * All author text is plain text and escaped on output.
 */
final class QuoteBlock extends Block
{
    public function type(): string
    {
        return 'quote';
    }

    public function label(): string
    {
        return 'Quote';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A quotation with an optional attribution and source link.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedDocumentText;
    }

    public function defaultConfig(): array
    {
        return [
            'text' => 'Add a customer quote here.',
            'attribution' => null,
            'cite_url' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:600'],
            'attribution' => ['nullable', 'string', 'max:120'],
            'cite_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function formSchema(): array
    {
        return [
            Textarea::make('text')
                ->label('Quote text')
                ->required()
                ->rows(3)
                ->maxLength(600)
                ->live(onBlur: true)
                ->columnSpanFull(),
            TextInput::make('attribution')
                ->label('Attribution')
                ->helperText('Who said it, for example a person or publication name.')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('cite_url')
                ->label('Source URL')
                ->helperText('Optional link to the source of the quote. http(s), mailto, tel, or a root-relative path.')
                ->maxLength(255)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $text = trim((string) ($config['text'] ?? ''));

        return $text !== '' ? Str::limit($text, 60) : null;
    }
}
