<?php

namespace App\Http\Controllers;

use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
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

        $codeOfConductDocuments = InvestorDocument::query()
            ->published()
            ->forHub(InvestorDocumentType::HUB_CODE_OF_CONDUCT)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
            ->get();

        $policies = InvestorDocument::query()
            ->published()
            ->forHub(InvestorDocumentType::HUB_POLICIES)
            ->whereNotNull('media_id')
            ->ordered()
            ->with(['file', 'type'])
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
            'codeOfConductDocuments' => $codeOfConductDocuments,
            'policies' => $policies,
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'seo' => $seo,
        ]);
    }

    /**
     * One page, one document: the hub lists titles and links straight
     * here. The section in the URL must match the document's hub, so a
     * Code of Conduct document never renders under /compliance/.
     */
    public function document(string $section, string $slug): View
    {
        $hub = match ($section) {
            'code-of-conduct' => InvestorDocumentType::HUB_CODE_OF_CONDUCT,
            'compliance' => InvestorDocumentType::HUB_POLICIES,
            default => abort(404),
        };

        $document = InvestorDocument::query()
            ->published()
            ->forHub($hub)
            ->where('slug', $slug)
            ->whereNotNull('media_id')
            ->with(['file', 'type'])
            ->firstOrFail();

        $sectionLabel = $section === 'code-of-conduct' ? 'Code of Conduct' : 'Corporate Governance';
        $url = $document->governanceUrl() ?? route('governance.index');

        $excerpt = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($document->description ?? $document->summary ?? ''))));

        $heroImage = $this->heroImage();

        $seo = app(SeoService::class)->webPage(
            $document->title,
            $excerpt !== '' ? mb_substr($excerpt, 0, 160) : $document->title,
            $url,
            [
                ['name' => 'Governance', 'item' => route('governance.index')],
                ['name' => $sectionLabel, 'item' => route('governance.index')],
                ['name' => $document->title, 'item' => $url],
            ],
        )->toArray();

        return view('governance.document', [
            'document' => $document,
            'section' => $section,
            'sectionLabel' => $sectionLabel,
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
}
