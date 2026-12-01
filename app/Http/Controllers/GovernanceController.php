<?php

namespace App\Http\Controllers;

use App\Enums\InvestorDocumentCategory;
use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\Project;
use App\Support\Seo\SeoService;
use Illuminate\View\View;

class GovernanceController extends Controller
{
    public function index(): View
    {
        $committees = Committee::query()
            ->published()
            ->ordered()
            ->with(['chair.photo', 'members.photo', 'type'])
            ->get();

        $policies = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::Policy)
            ->ordered()
            ->with('file')
            ->limit(5)
            ->get();

        $heroImage = $this->heroImage();

        $seo = app(SeoService::class)->simple(
            'Governance',
            'Corporate governance of BORAK — the board, its committees, policies and compliance.',
            route('governance.index'),
            'website',
            [['name' => 'Governance', 'item' => route('governance.index')]],
        )->toArray();

        return view('governance.index', [
            'committees' => $committees,
            'policies' => $policies,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'seo' => $seo,
        ]);
    }

    /**
     * The hero photograph: the cover of the first featured published
     * project (or the first published one with a cover). Mirrors
     * CompanyLeadershipController::heroImage — null when no published
     * project carries a public cover, and the page falls back to the
     * compact gradient hero.
     */
    private function heroImage(): ?Media
    {
        $project = Project::query()
            ->published()
            ->with('coverReference.media')
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->limit(12)
            ->get()
            ->first(fn (Project $candidate): bool => $candidate->coverReference?->media instanceof Media
                && $candidate->coverReference->media->isPublic()
                && $candidate->coverReference->media->isImage());

        return $project?->coverReference?->media;
    }

    public function committees(): View
    {
        $committees = Committee::query()
            ->published()
            ->ordered()
            ->with(['chair.photo', 'members.photo', 'type'])
            ->get();

        $heroImage = $this->heroImage();

        $seo = app(SeoService::class)->simple(
            'Board Committees',
            'Committees of the board of BORAK, their charters and members.',
            route('governance.committees'),
            'website',
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => 'Committees', 'item' => route('governance.committees')],
            ],
        )->toArray();

        return view('governance.committees', [
            'committees' => $committees,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'seo' => $seo,
        ]);
    }

    public function committee(string $slug): View
    {
        $committee = Committee::query()
            ->published()
            ->where('slug', $slug)
            ->with(['chair', 'members', 'type'])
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

        $heroImage = $this->heroImage();

        $seo = app(SeoService::class)->webPage(
            $committee->name,
            $committee->charter
                ? mb_substr(trim(preg_replace('/\s+/', ' ', $committee->charter)), 0, 160)
                : 'Charter and members of the '.$committee->name.' of BORAK.',
            $url,
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => 'Committees', 'item' => route('governance.committees')],
                ['name' => $committee->name, 'item' => $url],
            ],
        )->toArray();

        return view('governance.committee', [
            'committee' => $committee,
            'members' => $members,
            'chair' => $chair,
            'chairRole' => $chair !== null ? $committee->chairRole() : null,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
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

        $seo = app(SeoService::class)->simple(
            'Policies',
            'Policies of BORAK — corporate governance, code of conduct and other board-approved policies.',
            route('governance.policies'),
            'website',
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => 'Policies', 'item' => route('governance.policies')],
            ],
        )->toArray();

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

        $seo = app(SeoService::class)->webPage(
            'Compliance',
            'Corporate governance compliance of BORAK — the governance statement, code of conduct and board committees.',
            route('governance.compliance'),
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => 'Compliance', 'item' => route('governance.compliance')],
            ],
        )->toArray();

        return view('governance.compliance', [
            'policies' => $policies,
            'committees' => $committees,
            'seo' => $seo,
        ]);
    }
}
