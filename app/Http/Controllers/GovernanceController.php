<?php

namespace App\Http\Controllers;

use App\Enums\InvestorDocumentCategory;
use App\Models\Committee;
use App\Models\InvestorDocument;
use Illuminate\View\View;

class GovernanceController extends Controller
{
    public function index(): View
    {
        $committees = Committee::query()
            ->published()
            ->ordered()
            ->with(['chair', 'members'])
            ->get();

        $policies = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::Policy)
            ->ordered()
            ->limit(5)
            ->get();

        $seo = [
            'title' => 'Governance',
            'description' => 'Corporate governance of BORAK — the board, its committees, policies and compliance.',
            'canonical' => route('governance.index'),
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'Governance',
                    'url' => route('governance.index'),
                    'description' => 'Corporate governance of BORAK — the board, its committees, policies and compliance.',
                ],
                $this->breadcrumbs([
                    ['name' => 'Governance', 'item' => route('governance.index')],
                ]),
            ],
        ];

        return view('governance.index', [
            'committees' => $committees,
            'policies' => $policies,
            'seo' => $seo,
        ]);
    }

    public function committees(): View
    {
        $committees = Committee::query()
            ->published()
            ->ordered()
            ->with(['chair', 'members'])
            ->get();

        $seo = [
            'title' => 'Board Committees',
            'description' => 'Committees of the board of BORAK, their charters and members.',
            'canonical' => route('governance.committees'),
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'Board Committees',
                    'url' => route('governance.committees'),
                    'description' => 'Committees of the board of BORAK, their charters and members.',
                ],
                $this->breadcrumbs([
                    ['name' => 'Governance', 'item' => route('governance.index')],
                    ['name' => 'Committees', 'item' => route('governance.committees')],
                ]),
            ],
        ];

        return view('governance.committees', [
            'committees' => $committees,
            'seo' => $seo,
        ]);
    }

    public function committee(string $slug): View
    {
        $committee = Committee::query()
            ->published()
            ->where('slug', $slug)
            ->with(['chair', 'members'])
            ->firstOrFail();

        // Only currently published people render. A member whose leadership
        // record was unpublished or deleted never appears here. The chair
        // renders separately above the grid, so they are excluded here.
        $membersQuery = $committee->members()
            ->published()
            ->ordered()
            ->with('photo');

        if ($committee->chair_person_id !== null) {
            $membersQuery->where('people.id', '!=', $committee->chair_person_id);
        }

        $members = $membersQuery->get();

        $chair = $committee->chair;

        if ($chair !== null && ! $chair->isPublished()) {
            $chair = null;
        }

        $url = route('governance.committees.show', ['slug' => $committee->slug]);

        $seo = [
            'title' => $committee->name,
            'description' => $committee->charter
                ? mb_substr(trim(preg_replace('/\s+/', ' ', $committee->charter)), 0, 160)
                : 'Charter and members of the '.$committee->name.' of BORAK.',
            'canonical' => $url,
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebPage',
                    'name' => $committee->name,
                    'url' => $url,
                ],
                $this->breadcrumbs([
                    ['name' => 'Governance', 'item' => route('governance.index')],
                    ['name' => 'Committees', 'item' => route('governance.committees')],
                    ['name' => $committee->name, 'item' => $url],
                ]),
            ],
        ];

        return view('governance.committee', [
            'committee' => $committee,
            'members' => $members,
            'chair' => $chair,
            'seo' => $seo,
        ]);
    }

    public function policies(): View
    {
        $documents = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::Policy)
            ->ordered()
            ->with('file')
            ->get();

        $seo = [
            'title' => 'Policies',
            'description' => 'Policies of BORAK — corporate governance, code of conduct and other board-approved policies.',
            'canonical' => route('governance.policies'),
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'Policies',
                    'url' => route('governance.policies'),
                    'description' => 'Policies of BORAK — corporate governance, code of conduct and other board-approved policies.',
                ],
                $this->breadcrumbs([
                    ['name' => 'Governance', 'item' => route('governance.index')],
                    ['name' => 'Policies', 'item' => route('governance.policies')],
                ]),
            ],
        ];

        return view('governance.documents', [
            'documents' => $documents,
            'title' => 'Policies',
            'intro' => 'Board-approved policies of BORAK.',
            'emptyTitle' => 'Policies are not published yet',
            'emptyText' => 'Verified policies will be published here once they are approved by the board.',
            'seo' => $seo,
        ]);
    }

    public function compliance(): View
    {
        $policies = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::Policy)
            ->ordered()
            ->with('file')
            ->get();

        $committees = Committee::query()
            ->published()
            ->ordered()
            ->get(['slug', 'name']);

        $seo = [
            'title' => 'Compliance',
            'description' => 'Corporate governance compliance of BORAK — the governance statement, code of conduct and board committees.',
            'canonical' => route('governance.compliance'),
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebPage',
                    'name' => 'Compliance',
                    'url' => route('governance.compliance'),
                    'description' => 'Corporate governance compliance of BORAK.',
                ],
                $this->breadcrumbs([
                    ['name' => 'Governance', 'item' => route('governance.index')],
                    ['name' => 'Compliance', 'item' => route('governance.compliance')],
                ]),
            ],
        ];

        return view('governance.compliance', [
            'policies' => $policies,
            'committees' => $committees,
            'seo' => $seo,
        ]);
    }

    /**
     * @param  array<int, array{name: string, item: string}>  $trail
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $trail): array
    {
        $items = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => url('/'),
            ],
        ];

        foreach ($trail as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 2,
                'name' => $crumb['name'],
                'item' => $crumb['item'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }
}
