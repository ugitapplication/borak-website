<?php

namespace App\Support\Blocks\Types;

use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use App\Support\Pages\PageMediaReferenceExtractor;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * Company intro — ERA (clean homepage rebuild, 2026-12-05).
 *
 * The same company introduction as the legacy `company_intro` block —
 * same admin fields, same verified copy — rendered in the ERA design
 * language: a cream band that rises with the arch dome after the
 * search strip, the tall main image with an optional smaller
 * overlapping second image beside an eyebrow, a serif word-masked
 * headline and two link calls to action.
 *
 * The legacy `company_intro` block and its blade are NOT touched by
 * this type: they stay registered and usable on other pages, and the
 * old homepage row stays in the database until HASAN deletes it. The
 * homepage registry wires this type as the intro section; the legacy
 * type stays retired there. Content is shared by copying the legacy
 * block's config at seed time (IntroEraBlockSeeder), never by
 * pointing this block at the old row.
 *
 * The image label is an ivory chip overlapping the main image's top-left
 * corner (empty hides it with no layout shift); an optional caption sits
 * inside the image at the bottom-left and an optional note below it with
 * a short blue rule — both exist for the dummy-image phase and are cleared
 * once real photos go in. An optional statement line (verified brand copy
 * from the logo statement) sits between the body and the links.
 *
 * A "Short preview" toggle clamps the body to three lines with a
 * Read more button on mobile (desktop always shows the full text);
 * off shows the full text everywhere.
 *
 * The second image is optional: with no secondary image the section
 * renders a single image, and with no image at all it renders text only
 * — never a broken image or an admin hint. Copy must stay to verified
 * facts (see the seeder defaults); no invented numbers, quotes or
 * statistics belong here.
 */
final class IntroEraBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'intro-era';
    }

    public function label(): string
    {
        return 'Company intro — ERA';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'The homepage company introduction in the ERA design: cream band with arch dome, image pair beside a headline, copy and two links.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBuildingOffice2;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Building Dhaka since 1991.',
            'body' => '<p>BORAK was incorporated on 18 August 1991 and began commercial operations in 1996. On 28 August 2010 the company became a public limited company.</p><p>The company’s head office is at Unique Trade Centre, The Westin Dhaka. Ready-mix concrete operations are based at Patira-Khilkhet in Dhaka and Nilnagar-Konabari in Gazipur.</p>',
            'truncate_body' => false,
            'media_id' => null,
            'secondary_media_id' => null,
            'image_label' => 'Est. 1991 · Dhaka',
            'image_caption' => 'Illustrative study',
            'image_note' => 'Illustrative imagery · Not a specific Borak development',
            'statement' => 'It exemplifies innovation, integrity, quality, performance, perfection and service above all.',
            'primary_cta_label' => 'Read our story',
            'primary_cta_url' => '/company',
            'secondary_cta_label' => 'Speak with our team',
            'secondary_cta_url' => '/contact',
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:200000'],
            'truncate_body' => ['nullable', 'boolean'],
            'media_id' => ['nullable', 'integer'],
            'secondary_media_id' => ['nullable', 'integer'],
            'image_label' => ['nullable', 'string', 'max:60'],
            'image_caption' => ['nullable', 'string', 'max:120'],
            'image_note' => ['nullable', 'string', 'max:200'],
            'statement' => ['nullable', 'string', 'max:300'],
            'primary_cta_label' => ['nullable', 'string', 'max:60'],
            'primary_cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'secondary_cta_label' => ['nullable', 'string', 'max:60'],
            'secondary_cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            RichEditor::make('body')
                ->fileAttachments(false)
                ->plugins([MediaImagePlugin::make()])
                ->helperText('Images are picked from the Media Library; only public images are allowed.')
                ->columnSpanFull(),
            Toggle::make('truncate_body')
                ->label('Short preview with Read more')
                ->helperText('On mobile, show the first 3 lines with a “Read more” button that expands the full text. Desktop always shows the full text. Off shows the full text everywhere.')
                ->columnSpanFull(),
            Textarea::make('statement')
                ->label('Statement line (optional)')
                ->rows(3)
                ->maxLength(300)
                ->helperText('Italic serif line between the copy and the links, with a blue rule. Leave empty to hide it.')
                ->columnSpanFull(),
            $this->mediaPicker('media_id', 'Main image')
                ->columnSpanFull(),
            $this->mediaPicker('secondary_media_id', 'Second image (optional)')
                ->helperText('Overlaps the main image at the bottom-right. Leave empty for a single image.')
                ->columnSpanFull(),
            TextInput::make('image_label')
                ->label('Label on the main image')
                ->maxLength(60)
                ->helperText('Overlaps the top-left corner of the main image, for example “Est. 1991 · Dhaka”. Leave empty to hide it.')
                ->columnSpanFull(),
            TextInput::make('image_caption')
                ->label('Caption inside the main image')
                ->maxLength(120)
                ->helperText('Small white capitals at the bottom-left of the main image, for example “Illustrative study”. Leave empty to hide it.')
                ->columnSpanFull(),
            TextInput::make('image_note')
                ->label('Note below the main image')
                ->maxLength(200)
                ->helperText('Shown below the image with a short blue rule. Clear it once real photos replace the dummy images.')
                ->columnSpanFull(),
            TextInput::make('primary_cta_label')
                ->label('First link label')
                ->maxLength(60),
            TextInput::make('primary_cta_url')
                ->label('First link URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
            TextInput::make('secondary_cta_label')
                ->label('Second link label')
                ->maxLength(60),
            TextInput::make('secondary_cta_url')
                ->label('Second link URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach (['media_id', 'secondary_media_id'] as $key) {
            if (($config[$key] ?? null) !== null) {
                $ids[] = (int) $config[$key];
            }
        }

        $body = $config['body'] ?? null;

        if (is_string($body) && $this->visibleText($body) !== '') {
            $ids = [...$ids, ...app(PageMediaReferenceExtractor::class)->extract($body, self::VALIDATION_KEY)];
        }

        return array_values(array_unique($ids));
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }

    protected function assertSemantics(array $config): void
    {
        foreach (['primary_cta', 'secondary_cta'] as $cta) {
            $label = trim((string) ($config["{$cta}_label"] ?? ''));
            $url = trim((string) ($config["{$cta}_url"] ?? ''));

            if (($label === '') !== ($url === '')) {
                throw ValidationException::withMessages([
                    self::VALIDATION_KEY => 'A company intro link needs both a label and a URL.',
                ]);
            }
        }

        if ($this->visibleTextFromState($config['body'] ?? null) === '') {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A company intro needs visible body text.',
            ]);
        }
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;

        return trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    }

    private function visibleTextFromState(mixed $content): string
    {
        if (is_string($content)) {
            return $this->visibleText($content);
        }

        $parts = [];
        $this->collectProseMirrorText($content, $parts);

        return trim(preg_replace('/\s+/', ' ', implode(' ', $parts)) ?? '');
    }

    /**
     * @param  array<int, string>  $parts
     */
    private function collectProseMirrorText(mixed $node, array &$parts): void
    {
        if (! is_array($node)) {
            return;
        }

        if (isset($node['text']) && is_string($node['text'])) {
            $parts[] = $node['text'];
        }

        foreach ((array) ($node['content'] ?? []) as $child) {
            $this->collectProseMirrorText($child, $parts);
        }
    }
}
