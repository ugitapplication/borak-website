<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * FAQ — a list of questions and plain-text answers rendered as
 * <details>/<summary> elements, plus FAQPage JSON-LD for search engines.
 * Answers are plain text and escaped on output; no markup is allowed.
 */
final class FaqBlock extends Block
{
    public function type(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'FAQ';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'Frequently asked questions with answers, plus FAQ structured data.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedDocumentDuplicate;
    }

    public function defaultConfig(): array
    {
        return [
            'heading' => null,
            'items' => [
                ['question' => 'Add your first question here.', 'answer' => 'Add the answer here.'],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:180'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['array:question,answer'],
            'items.*.question' => ['required', 'string', 'max:200'],
            'items.*.answer' => ['required', 'string', 'max:1000'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Repeater::make('items')
                ->label('Questions and answers')
                ->schema([
                    TextInput::make('question')
                        ->label('Question')
                        ->required()
                        ->maxLength(200),
                    Textarea::make('answer')
                        ->label('Answer')
                        ->helperText('Plain text only. Links and formatting are not supported here.')
                        ->required()
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(20)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['question'] ?? null) ? $state['question'] : null)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        if ($heading !== '') {
            return $heading;
        }

        $count = count((array) ($config['items'] ?? []));

        return $count > 0 ? $count.' question'.($count === 1 ? '' : 's') : null;
    }
}
