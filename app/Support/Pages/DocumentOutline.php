<?php

namespace App\Support\Pages;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;

/**
 * Builds the in-page outline for a long-form HTML body (the legal pages
 * and any content page authored as one HTML document).
 *
 * Two rendering problems are solved here, both for bodies the CMS stores
 * as a single HTML string:
 *
 * 1. The page hero already prints the title, and the body often repeats
 *    it as an <h1>. When the text is identical the duplicate heading is
 *    dropped, so the page never shows the same title twice.
 * 2. A legal page can run 6,000px deep. Every h2 gets a stable id and the
 *    caller receives the label list for the "On this page" rail, so the
 *    reader can jump to a section instead of scrolling.
 *
 * Only the outline metadata is invented here — the body text itself is
 * always the stored, already-sanitized CMS content.
 */
final class DocumentOutline
{
    /**
     * @return array{html: string, headings: list<array{id: string, label: string}>}
     */
    public static function build(string $html, ?string $pageTitle = null): array
    {
        $untouched = ['html' => $html, 'headings' => []];

        if (trim($html) === '') {
            return $untouched;
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div data-outline-root>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;

        if (! $loaded || ! $root instanceof DOMElement) {
            return $untouched;
        }

        self::dropDuplicateTitle($root, $pageTitle);

        // The ids must be written before the HTML is serialized.
        $headings = self::numberHeadings($document, $root);

        return [
            'html' => self::innerHtml($document, $root),
            'headings' => $headings,
        ];
    }

    /**
     * The article hero prints `$page->title`, so a body that opens with
     * the same <h1> is a duplicate. Only an exact (case/space-insensitive)
     * match is removed; any different leading heading is the author's.
     */
    private static function dropDuplicateTitle(DOMElement $root, ?string $pageTitle): void
    {
        if ($pageTitle === null) {
            return;
        }

        $headings = $root->getElementsByTagName('h1');
        $first = $headings->item(0);

        if ($first === null) {
            return;
        }

        if (self::normalizeText($first->textContent) !== self::normalizeText($pageTitle)) {
            return;
        }

        $first->parentNode?->removeChild($first);
    }

    /**
     * Adds a slug id (unique within the document) to every h2 and returns
     * the labels in reading order.
     *
     * @return list<array{id: string, label: string}>
     */
    private static function numberHeadings(DOMDocument $document, DOMElement $root): array
    {
        $headings = [];
        $used = [];

        foreach ($root->getElementsByTagName('h2') as $index => $heading) {
            $label = trim(preg_replace('/\s+/', ' ', $heading->textContent) ?? '');

            if ($label === '') {
                continue;
            }

            $id = trim($heading->getAttribute('id'));

            if ($id === '') {
                $id = self::uniqueId(Str::slug($label), $index, $document, $used);
                $heading->setAttribute('id', $id);
            }

            $used[] = $id;
            $headings[] = ['id' => $id, 'label' => $label];
        }

        return $headings;
    }

    /**
     * @param  list<string>  $used
     */
    private static function uniqueId(string $base, int $index, DOMDocument $document, array $used): string
    {
        $base = $base !== '' ? $base : 'section-'.($index + 1);

        // A heading such as "1. Introduction" slugifies to "1-introduction",
        // and an id starting with a digit cannot be used in a CSS selector —
        // any script doing querySelector('#...') on it throws. Prefix those.
        if (preg_match('/^[a-z]/', $base) !== 1) {
            $base = 'section-'.$base;
        }

        $candidate = $base;
        $suffix = 2;

        while (in_array($candidate, $used, true) || $document->getElementById($candidate) !== null) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private static function innerHtml(DOMDocument $document, DOMElement $root): string
    {
        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        return $html;
    }

    private static function normalizeText(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }
}
