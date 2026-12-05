<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Call to Action — a focused conversion block in two presentations: a
 * contained panel (the homepage's closing chapter, with the verified
 * phone, email and head office from the site settings) or a full-width
 * band over a photograph (a story page's quieter close, with two
 * buttons and no contact rows). Both share the same words; the editor
 * picks the weight the page needs.
 */
final class CtaBlock extends Block
{
    use HasPublicImageSelect;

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
        return 'Heading, short copy and one or two button destinations — as a contained panel or a full-width photo band.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMegaphone;
    }

    public function defaultConfig(): array
    {
        return [
            'style' => 'panel',
            'eyebrow' => null,
            // PLACEHOLDER (ERA port, Phase 5) — the reference template's
            // closing line, adapted for Borak. HASAN's wording approval
            // is still open (plan §5 Q2): an editor should replace this
            // with Borak's own words before go-live. Never presented as
            // a verified fact — it is a headline, not a claim.
            'heading' => 'A short conversation is enough to understand which home fits you.',
            'heading_accent' => null,
            'description' => null,
            'background_media_id' => null,
            'button_label' => 'Book a call',
            'button_url' => '/contact',
            // 'link' opens button_url; 'book_a_call' opens the
            // book-a-call modal instead (ERA port, Phase 5) and the
            // URL is then only the no-JS fallback.
            'button_action' => 'link',
            'secondary_button_label' => null,
            'secondary_button_url' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'style' => ['nullable', 'string', Rule::in(['panel', 'band'])],
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:160'],
            'heading_accent' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'background_media_id' => ['nullable', 'integer'],
            'button_label' => ['required', 'string', 'max:60'],
            'button_url' => ['required', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'button_action' => ['nullable', 'string', Rule::in(['link', 'book_a_call'])],
            'secondary_button_label' => ['nullable', 'string', 'max:60'],
            'secondary_button_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        if (($config['background_media_id'] ?? null) !== null) {
            $ids[] = (int) $config['background_media_id'];
        }

        return $ids;
    }

    public function formSchema(): array
    {
        return [
            Select::make('style')
                ->label('Presentation')
                ->options(['panel' => 'Panel — contained card with contact details', 'band' => 'Band — full width over a photo, two buttons'])
                ->default('panel')
                ->native(false)
                ->helperText('The band is the compact close for story pages; the panel carries the phone, email and head office from Settings.')
                ->columnSpanFull(),
            TextInput::make('eyebrow')
                ->maxLength(60)
                ->helperText('Optional small label above the heading, e.g. "Contact".')
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true)
                ->columnSpanFull(),
            TextInput::make('heading_accent')
                ->label('Heading accent')
                ->maxLength(80)
                ->helperText('Optional. Shown in italic blue right after the heading, e.g. the last word or two.')
                ->columnSpanFull(),
            Textarea::make('description')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),
            $this->mediaPicker('background_media_id', 'Background photo')
                ->helperText('Only used by the band presentation; the photo sits under a dark overlay.')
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
            Select::make('button_action')
                ->label('Button action')
                ->options([
                    'link' => 'Open the button URL',
                    'book_a_call' => 'Open the book-a-call modal',
                ])
                ->default('link')
                ->native(false)
                ->helperText('Book a call opens the call-request form (a real enquiry in the inbox); the URL stays as the fallback when JavaScript is off.')
                ->columnSpanFull(),
            TextInput::make('secondary_button_label')
                ->label('Second button label')
                ->maxLength(60)
                ->helperText('Optional. Rendered as an outline button beside the main one.')
                ->columnSpanFull(),
            TextInput::make('secondary_button_url')
                ->label('Second button URL')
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
