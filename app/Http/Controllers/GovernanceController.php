<?php

namespace App\Http\Controllers;

use App\Enums\GovernanceContentPage;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\Person;
use App\Models\Project;
use App\Support\Seo\SeoService;
use Illuminate\Database\Eloquent\Builder;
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
            ->forHub(InvestorDocumentType::HUB_POLICIES)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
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
     * Mirrors CompanyLeadershipController::heroImage. Null when no
     * published project carries a public cover; the page falls back to
     * the compact gradient hero.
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

        // Only currently published people render; the chair renders
        // separately above the grid, so they are excluded here.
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
                ? mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($committee->charter))), 0, 160)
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
            ->forHub(InvestorDocumentType::HUB_POLICIES)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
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

    /**
     * The board-approved statement and topics written by the Company
     * Secretary, plus the full Code of Conduct document to download.
     * Until the content is published, the page shows an honest empty state.
     */
    public function codeOfConduct(): View
    {
        $content = GovernanceContent::query()
            ->published()
            ->ofPage(GovernanceContentPage::CodeOfConduct)
            ->with('document.file')
            ->first();

        $documents = InvestorDocument::query()
            ->published()
            ->forHub(InvestorDocumentType::HUB_CODE_OF_CONDUCT)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
            ->get();

        // The picked document may predate the hub listing or sit under
        // another type: keep it visible once, never twice.
        if ($content?->document !== null && ! $documents->contains('id', $content->document->getKey())) {
            $documents->push($content->document);
        }

        $heroImage = $this->heroImage();

        $seo = app(SeoService::class)->webPage(
            'Code of Conduct',
            'Code of conduct of BORAK — the ethical standards and business conduct expected of the board, management and employees.',
            route('governance.code-of-conduct'),
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => 'Code of Conduct', 'item' => route('governance.code-of-conduct')],
            ],
        )->toArray();

        return view('governance.code-of-conduct', [
            'content' => $content,
            'documents' => $documents,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'seo' => $seo,
        ]);
    }

    public function compliance(): View
    {
        $content = GovernanceContent::query()
            ->published()
            ->ofPage(GovernanceContentPage::Compliance)
            ->with('document.file')
            ->first();

        $boardCount = Person::query()
            ->published()
            ->whereHas('groups', fn (Builder $group): Builder => $group->where('is_board', true))
            ->count();

        $policies = InvestorDocument::query()
            ->published()
            ->forHub(InvestorDocumentType::HUB_POLICIES)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
            ->get();

        $committees = Committee::query()
            ->published()
            ->ordered()
            ->get(['slug', 'name']);

        $heroImage = $this->heroImage();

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
            'content' => $content,
            'boardCount' => $boardCount,
            'policies' => $policies,
            'committees' => $committees,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'seo' => $seo,
        ]);
    }
}
