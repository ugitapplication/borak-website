<?php

namespace App\Support\Blocks\Types;

use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Support\Blocks\Block;
use App\Support\Pages\PageMediaReferenceExtractor;
use Filament\Forms\Components\RichEditor;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rich Text — sanitized rich content. Security rules (sanitization, media
 * reference validation) are identical to the legacy RichEditor page mode.
 */
final class RichTextBlock extends Block
{
    public function type(): string
    {
        return 'rich_text';
    }

    public function label(): string
    {
        return 'Rich Text';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'Formatted body copy with headings, lists, links and embedded Media Library images.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedDocumentText;
    }

    public function defaultConfig(): array
    {
        return [
            // Placeholder copy: a fresh block must save cleanly, so the
            // default is valid copy the author replaces (see also the
            // matching BLOCK_DEFAULTS in the visual editor).
            'content' => 'Add your text here.',
        ];
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:200000'],
        ];
    }

    public function formSchema(): array
    {
        return [
            RichEditor::make('content')
                ->fileAttachments(false)
                ->plugins([MediaImagePlugin::make()])
                ->helperText('Images are picked from the Media Library; only public images are allowed.')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        // The dehydrated state is an HTML string; anything else (e.g. the
        // raw ProseMirror document) cannot yield media references.
        $content = $config['content'] ?? null;

        if (! is_string($content) || $this->visibleText($content) === '') {
            return [];
        }

        // Re-verifies every embedded reference (public images only) and
        // throws on anything malformed — the same rule the legacy
        // RichEditor page content is held to.
        return app(PageMediaReferenceExtractor::class)->extract($content, self::VALIDATION_KEY);
    }

    public function summary(array $config): ?string
    {
        // The Builder's item header calls summary() with the *raw* item
        // state, where RichEditor content is still a ProseMirror document
        // (an array). Handle both shapes.
        $text = $this->visibleTextFromState($config['content'] ?? null);

        return $text !== '' ? Str::limit($text, 60) : null;
    }

    protected function assertSemantics(array $config): void
    {
        if ($this->visibleTextFromState($config['content'] ?? null) === '') {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A Rich Text block needs visible text.',
            ]);
        }
    }

    /**
     * Visible text content, ignoring scripts and styles (which carry no
     * author-visible words and never reach the rendered page).
     */
    private function visibleText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;

        return trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    }

    /**
     * Visible text from either an HTML string (dehydrated state) or a
     * ProseMirror document array (raw form state).
     */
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

        $children = $node['content'] ?? [];

        if (is_array($children)) {
            foreach ($children as $child) {
                $this->collectProseMirrorText($child, $parts);
            }
        }
    }
}
