<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = Page::query()
            ->published()
            ->where('slug', '!=', config('pages.home_slug', 'home'))
            ->orderBy('slug')
            ->get(['slug', 'updated_at']);

        $projects = Project::query()
            ->published()
            ->ordered()
            ->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', [
                'pages' => $pages,
                'projects' => $projects,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
