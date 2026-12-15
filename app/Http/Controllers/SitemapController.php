<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\Redirect;
use App\Support\Seo\SeoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * `/sitemap.xml` is an index over three segments — pages, projects,
 * documents — so no single file grows unbounded and a crawler can
 * re-fetch one section. Every segment excludes drafts, scheduled and
 * deleted records, and any slug with an active redirect (a retired
 * address must not be advertised as canonical). Only published, public
 * (ungated) documents appear in the documents segment.
 */
class SitemapController extends Controller
{
    /**
     * Company sub-pages live at `/company/<slug>`, not at `/<slug>`.
     *
     * @var array<int, string>
     */
    private const COMPANY_SUBPAGE_SLUGS = [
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
            'companySubpages' => $entries['companySubpages'],
            'investorDocuments' => $this->publicDocuments(),
            'committees' => $entries['committees'],
            'governanceDocuments' => $entries['governanceDocuments'],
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
     * Shared by the pages segment and the human sitemap, so the two can never drift apart.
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
            ->get(['slug', 'title', 'canonical_url', 'updated_at'])
            ->reject(function (Page $page): bool {
                return Redirect::query()
                    ->active()
                    ->where('source_path', '/'.$page->slug)
                    ->exists();
            })
            ->values();

        $governanceDocuments = InvestorDocument::query()
            ->published()
            ->whereHas('type', fn (Builder $type): Builder => $type->whereIn('hub', [
                InvestorDocumentType::HUB_CODE_OF_CONDUCT,
                InvestorDocumentType::HUB_POLICIES,
            ]))
            ->whereNotNull('media_id')
            ->whereNotNull('slug')
            ->ordered()
            ->with('type')
            ->get(['id', 'slug', 'title', 'type_id', 'updated_at']);

        return [
            'pages' => $pages,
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
            'governanceDocuments' => $governanceDocuments,
            'investorHubUpdatedAt' => InvestorDocument::query()
                ->published()
                ->max('updated_at'),
            'governanceHubUpdatedAt' => collect([
                Committee::query()->published()->max('updated_at'),
                $governanceDocuments->max('updated_at'),
            ])->filter()->max(),
        ];
    }

    private function publicDocuments()
    {
        return InvestorDocument::query()
            ->published()
            ->where('is_gated', false)
            ->ordered()
            ->get(['id', 'title', 'updated_at']);
    }
}
