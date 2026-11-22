<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Seo\SeoService;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function show(string $slug, SeoService $seo): View
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            // Enabled blocks in deterministic order — one query, shared with
            // the block renderer so public rendering stays N+1-free.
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
