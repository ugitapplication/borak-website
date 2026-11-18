<?php

namespace App\Support\Pages;

use App\Models\Page;
use App\Support\Blocks\BlockRenderer;
use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Single rendering boundary for stored page content.
 *
 * Legacy pages render their stored, sanitized HTML. Block pages render the
 * page's enabled blocks through the shared block renderer, which applies
 * the registry and a fresh server-side validation to every block before
 * its partial is rendered.
 */
final class PageContentRenderer
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function render(Page $page): HtmlString
    {
        if (blank($page->content) && $page->content_type !== Page::CONTENT_TYPE_BLOCKS) {
            return new HtmlString('');
        }

        return match ($page->content_type) {
            Page::CONTENT_TYPE_HTML => new HtmlString(
                self::sanitizer()->sanitize((string) $page->content),
            ),
            Page::CONTENT_TYPE_BLOCKS => app(BlockRenderer::class)->render($page),
            default => new HtmlString(''),
        };
    }

    public static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https']),
        );
    }
}
