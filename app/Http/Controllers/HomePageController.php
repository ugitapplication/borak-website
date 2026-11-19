<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Projects\HomepageFeaturedProjects;
use Illuminate\View\View;

class HomePageController extends Controller
{
    public function __invoke(HomepageFeaturedProjects $featuredProjects): View
    {
        $page = Page::query()
            ->published()
            ->homepage()
            ->first();

        if (! $page instanceof Page) {
            return view('pages.home-fallback', [
                'featuredProjects' => $featuredProjects(),
            ]);
        }

        if ($page->content_type === Page::CONTENT_TYPE_BLOCKS) {
            // Blocks are authoritative on the homepage. The legacy featured
            // strip is not appended, so its query is skipped entirely.
            $page->load([
                'blocks' => fn ($query) => $query->where('is_enabled', true),
            ]);

            return view('pages.show', [
                'page' => $page,
                'preview' => false,
            ]);
        }

        return view('pages.show', [
            'page' => $page,
            'preview' => false,
            'featuredProjects' => $featuredProjects(),
        ]);
    }
}
