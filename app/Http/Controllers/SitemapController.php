<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\Redirect;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = Page::query()
            ->published()
            ->where('slug', '!=', Page::homeSlug())
            ->orderBy('slug')
            ->get(['slug', 'updated_at'])
            ->reject(function (Page $page): bool {
                // A retired address that redirects elsewhere must not be
                // advertised as a canonical sitemap entry.
                return Redirect::query()
                    ->active()
                    ->where('source_path', '/'.$page->slug)
                    ->exists();
            })
            ->values();

        $projects = Project::query()
            ->published()
            ->ordered()
            ->get(['slug', 'updated_at']);

        $companyProfile = CompanyProfile::query()
            ->published()
            ->first(['updated_at']);

        $leadershipUpdatedAt = Person::query()
            ->published()
            ->max('updated_at');

        return response()
            ->view('sitemap', [
                'pages' => $pages,
                'projects' => $projects,
                'companyProfile' => $companyProfile,
                'leadershipUpdatedAt' => $leadershipUpdatedAt,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
