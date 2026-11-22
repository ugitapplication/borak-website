<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\CompanyProfile;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\Redirect;
use Illuminate\Http\Response;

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
        $pages = Page::query()
            ->published()
            ->where('slug', '!=', Page::homeSlug())
            ->whereNotIn('slug', self::COMPANY_SUBPAGE_SLUGS)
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

        $companySubpages = Page::query()
            ->published()
            ->whereIn('slug', self::COMPANY_SUBPAGE_SLUGS)
            ->orderBy('slug')
            ->get(['slug', 'canonical_url', 'updated_at']);

        // Only published, public documents are advertised. Gated documents
        // (sign-in required) and drafts never appear in the sitemap.
        $investorDocuments = InvestorDocument::query()
            ->published()
            ->where('is_gated', false)
            ->ordered()
            ->get(['id', 'updated_at']);

        $committees = Committee::query()
            ->published()
            ->ordered()
            ->get(['slug', 'updated_at']);

        $investorHubUpdatedAt = InvestorDocument::query()
            ->published()
            ->max('updated_at');

        $governanceHubUpdatedAt = Committee::query()
            ->published()
            ->max('updated_at');

        return response()
            ->view('sitemap', [
                'pages' => $pages,
                'projects' => $projects,
                'companyProfile' => $companyProfile,
                'leadershipUpdatedAt' => $leadershipUpdatedAt,
                'companySubpages' => $companySubpages,
                'investorDocuments' => $investorDocuments,
                'committees' => $committees,
                'investorHubUpdatedAt' => $investorHubUpdatedAt,
                'governanceHubUpdatedAt' => $governanceHubUpdatedAt,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
