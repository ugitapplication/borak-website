<?php

namespace App\Support\Blocks\Types;

use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use App\Support\Pages\PageMediaReferenceExtractor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Editorial — About (ERA). The About page's statement sections (Who We
 * Are, We Belong, Foundation of Passion, Our Logo and Statement,
 * Company Profile, Company Charter) in the ERA design language: slow
 * side-entering images, mask-rise serif headings, line-by-line copy
 * reveals, portraits with desktop parallax.
 *
 * Config shape is identical to the generic Editorial block, so an
 * existing About editorial converts by type change only — its config
 * is never rewritten.
 */
final class AboutEditorialBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'about-editorial';
    }

    public function label(): string
    {
        return 'Editorial — About (ERA)';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'An About page editorial section: formatted copy with an optional image, in the calm ERA treatment.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedNewspaper;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a heading here.',
            'body' => 'Add your editorial copy here.',
            'media_id' => null,
            'media_position' => 'right',
            'media_fit' => 'cover',
            'media_caption' => null,
            'secondary_media_id' => null,
            'secondary_media_caption' => null,
            'drop_cap' => false,
            'highlights' => [],
            'cta_label' => null,
            'cta_url' => null,
            'tone' => 'default',
            'anchor_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:200000'],
            'media_id' => ['nullable', 'integer'],
            'media_position' => ['required', 'string', Rule::in(['left', 'right'])],
            'media_fit' => ['nullable', 'string', Rule::in(['cover', 'contain'])],
            'media_caption' => ['nullable', 'string', 'max:120'],
            'secondary_media_id' => ['nullable', 'integer'],
            'secondary_media_caption' => ['nullable', 'string', 'max:120'],
            'drop_cap' => ['nullable', 'boolean'],
            'highlights' => ['nullable', 'array', 'max:4'],
            'highlights.*.title' => ['required', 'string', 'max:80'],
            'highlights.*.description' => ['nullable', 'string', 'max:160'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'tone' => ['required', 'string', Rule::in(['default', 'subtle', 'dark'])],
            'anchor_id' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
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
            $this->mediaPicker('media_id', 'Supporting image')
                ->columnSpanFull(),
            TextInput::make('media_caption')
                ->label('Image caption')
                ->maxLength(120)
                ->helperText('A short label shown over the image, e.g. the building and area.'),
            $this->mediaPicker('secondary_media_id', 'Second image')
                ->helperText('Optional. Stacks below the supporting image.'),
            TextInput::make('secondary_media_caption')
                ->label('Second image caption')
                ->maxLength(120),
            Toggle::make('drop_cap')
                ->label('Drop cap')
                ->helperText('Open the body copy with a large first letter, magazine style.'),
            Repeater::make('highlights')
                ->label('Highlight cards')
                ->helperText('Optional. A row of small cards under the section, e.g. the sectors a story covers.')
                ->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    TextInput::make('description')->maxLength(160),
                ])
                ->maxItems(4)
                ->defaultItems(0)
                ->columnSpanFull(),
            Select::make('media_position')
                ->label('Image position')
                ->options(['right' => 'Right', 'left' => 'Left'])
                ->default('right')
                ->native(false)
                ->required(),
            Select::make('media_fit')
                ->label('Image fit')
                ->options(['cover' => 'Photograph — fills the frame', 'contain' => 'Logo or graphic — whole image visible'])
                ->default('cover')
                ->native(false)
                ->helperText('Logos and graphics are never cropped and never stretched; photographs fill their frame.'),
            Select::make('tone')
                ->label('Section tone')
                ->options(['default' => 'Default', 'subtle' => 'Subtle', 'dark' => 'Dark editorial'])
                ->default('default')
                ->native(false)
                ->required(),
            TextInput::make('cta_label')
                ->label('Link label')
                ->maxLength(60),
            TextInput::make('cta_url')
                ->label('Link URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
            TextInput::make('anchor_id')
                ->label('Anchor ID')
                ->maxLength(60)
                ->helperText('Optional. Lets other pages link straight to this section, e.g. "company-charter".')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        if (($config['media_id'] ?? null) !== null) {
            $ids[] = (int) $config['media_id'];
        }

        if (($config['secondary_media_id'] ?? null) !== null) {
            $ids[] = (int) $config['secondary_media_id'];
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
        $label = trim((string) ($config['cta_label'] ?? ''));
        $url = trim((string) ($config['cta_url'] ?? ''));

        if (($label === '') !== ($url === '')) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'An editorial link needs both a label and a URL.',
            ]);
        }

        if ($this->visibleTextFromState($config['body'] ?? null) === '') {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'An Editorial block needs visible body text.',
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
