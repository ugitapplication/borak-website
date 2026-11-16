<?php

namespace App\Support\Pages;

use App\Models\Page;
use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Single rendering boundary for stored page content.
 *
 * The admin editor writes HTML today; the future Visual Page Builder will
 * write versioned block JSON into the same `content` column. Keeping the
 * switch here means Filament's editor representation never leaks into the
 * public renderer.
 */
final class PageContentRenderer
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function render(Page $page): HtmlString
    {
        if (blank($page->content)) {
            return new HtmlString('');
        }

        return match ($page->content_type) {
            Page::CONTENT_TYPE_HTML => new HtmlString(
                self::sanitizer()->sanitize((string) $page->content),
            ),
            // Block rendering is implemented in the Visual Page Builder phase.
            Page::CONTENT_TYPE_BLOCKS => new HtmlString(''),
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
