<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Seo\SeoService;
use Illuminate\View\View;

/**
 * Company sub-pages managed as CMS pages.
 *
 * The page content lives in the CMS (draft until verified content is
 * supplied), but the public address is `/company/<slug>` — the slug is
 * reserved from the catch-all route and the page stores that address as
 * its canonical URL. A draft page is never reachable here.
 */
class CompanySubpageController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const SLUGS = [
        'message-chairperson',
        'message-md',
        'business-units',
        'group',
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
