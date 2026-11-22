<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\CompanyProfile;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\Redirect;
use App\Support\Seo\SeoService;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Segmented XML sitemap (Phase 4).
 *
 * `/sitemap.xml` is a sitemap index pointing at three segments — pages,
 * projects, documents — so no single file grows unbounded and a crawler
 * can re-fetch one section. There is no news segment: no Article model
 * exists until Phase 5, and an empty segment must not be emitted.
 *
 * Every segment excludes drafts, scheduled and deleted records, and any
 * slug that has an active redirect (a retired address must not be
 * advertised as canonical). Only published, public (ungated) documents
 * appear in the documents segment.
 *
 * `/sitemap` is the human-readable list of the same public URLs.
 */
class SitemapController extends Controller
{
    /**
     * Company sub-pages live at `/company/<slug>`, not at `/<slug>`.
     *
     * @var array<int, string>
     */
    private const COMPANY_SUBPAGE_SLUGS = [
        'message-chairperson',
        'message-md',
        'business-units',
        'group',
    ];

    public function __invoke(): Response
    {
        return response()
            ->view('sitemap.index')
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function pages(): Response
    {
        return response()
            ->view('sitemap.pages', $this->pageEntries())
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function projects(): Response
    {
        return response()
            ->view('sitemap.projects', [
                'projects' => Project::query()
                    ->published()
                    ->ordered()
                    ->get(['slug', 'updated_at']),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function documents(): Response
    {
        return response()
            ->view('sitemap.documents', [
                'investorDocuments' => $this->publicDocuments(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function human(): View
    {
        $entries = $this->pageEntries();

        return view('sitemap-human', [
            'pages' => $entries['pages'],
            'projects' => Project::query()
                ->published()
                ->ordered()
                ->get(['slug', 'name', 'updated_at']),
            'companyProfile' => $entries['companyProfile'],
            'companySubpages' => $entries['companySubpages'],
            'investorDocuments' => $this->publicDocuments(),
            'committees' => $entries['committees'],
            'seo' => app(SeoService::class)->simple(
                'Sitemap',
                'Every public page of the BORAK website — projects, company, investors and governance.',
                route('sitemap.human'),
                'website',
                [['name' => 'Sitemap', 'item' => route('sitemap.human')]],
            )->toArray(),
        ]);
    }

    /**
     * Everything the pages segment (and the human sitemap) needs, in one
     * place, so the two can never drift apart.
     *
     * @return array<string, mixed>
     */
    private function pageEntries(): array
    {
        $pages = Page::query()
            ->published()
            ->where('slug', '!=', Page::homeSlug())
            ->whereNotIn('slug', self::COMPANY_SUBPAGE_SLUGS)
            ->orderBy('slug')
            ->get(['slug', 'title', 'updated_at'])
            ->reject(function (Page $page): bool {
                // A retired address that redirects elsewhere must not be
                // advertised as a canonical sitemap entry.
                return Redirect::query()
                    ->active()
                    ->where('source_path', '/'.$page->slug)
                    ->exists();
            })
            ->values();

        return [
            'pages' => $pages,
            'companyProfile' => CompanyProfile::query()
                ->published()
                ->first(['updated_at']),
            'leadershipUpdatedAt' => Person::query()
                ->published()
                ->max('updated_at'),
            'companySubpages' => Page::query()
                ->published()
                ->whereIn('slug', self::COMPANY_SUBPAGE_SLUGS)
                ->orderBy('slug')
                ->get(['slug', 'title', 'canonical_url', 'updated_at']),
            'committees' => Committee::query()
                ->published()
                ->ordered()
                ->get(['slug', 'name', 'updated_at']),
            'investorHubUpdatedAt' => InvestorDocument::query()
                ->published()
                ->max('updated_at'),
            'governanceHubUpdatedAt' => Committee::query()
                ->published()
                ->max('updated_at'),
        ];
    }

    /**
     * Only published, public documents are advertised. Gated documents
     * (sign-in required) and drafts never appear in the sitemap.
     */
    private function publicDocuments()
    {
        return InvestorDocument::query()
            ->published()
            ->where('is_gated', false)
            ->ordered()
            ->get(['id', 'title', 'updated_at']);
    }
}
