<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Notice — a single, prominent editorial statement.
 *
 * The approved investor wording is supplied as copy by the editor; this
 * block never generates corporate or regulatory claims on its own.
 */
final class NoticeBlock extends Block
{
    public function type(): string
    {
        return 'notice';
    }

    public function label(): string
    {
        return 'Notice';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A prominent statement band with an optional supporting link.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMegaphone;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'body' => 'Add an important notice here.',
            'tone' => 'brand',
            'cta_label' => null,
            'cta_url' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:600'],
            'tone' => ['required', 'string', Rule::in(['brand', 'info', 'dark'])],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            Textarea::make('body')
                ->required()
                ->rows(3)
                ->maxLength(600)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Select::make('tone')
                ->label('Tone')
                ->options(['brand' => 'Brand', 'info' => 'Information', 'dark' => 'Dark'])
                ->default('brand')
                ->native(false)
                ->required(),
            TextInput::make('cta_label')
                ->label('Link label')
                ->maxLength(60),
            TextInput::make('cta_url')
                ->label('Link URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
        ];
    }

    public function summary(array $config): ?string
    {
        $body = trim((string) ($config['body'] ?? ''));

        return $body !== '' ? Str::limit($body, 60) : null;
    }

    protected function assertSemantics(array $config): void
    {
        $label = trim((string) ($config['cta_label'] ?? ''));
        $url = trim((string) ($config['cta_url'] ?? ''));

        if (($label === '') !== ($url === '')) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A notice link needs both a label and a URL.',
            ]);
        }
    }
}
