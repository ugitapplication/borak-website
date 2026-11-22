<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Seo\SeoService;
use Illuminate\View\View;

/**
 * Legal pages managed as CMS pages.
 *
 * The slugs are reserved, so these pages need explicit routes instead of
 * the catch-all. The content lives in the CMS (draft until verified legal
 * text is supplied); a draft page is never reachable here.
 */
class LegalPageController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const SLUGS = [
        'privacy',
        'terms',
        'cookies',
        'accessibility',
    ];

    public function show(string $slug, SeoService $seo): View
    {
        abort_unless(in_array($slug, self::SLUGS, true), 404);

        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            $page->load([
                'blocks' => fn ($query) => $query->where('is_enabled', true),
            ]);
        }

        return view('pages.show', [
            'page' => $page,
            'preview' => false,
            'seo' => $seo->forPage($page)->toArray(),
        ]);
    }
}
