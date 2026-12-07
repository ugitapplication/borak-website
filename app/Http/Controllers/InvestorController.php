<?php

namespace App\Http\Controllers;

use App\Enums\InvestorDocumentCategory;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\Project;
use App\Support\Seo\SeoService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorController extends Controller
{
    public function index(SeoService $seoService): View
    {
        $counts = collect(InvestorDocumentCategory::cases())
            ->mapWithKeys(fn (InvestorDocumentCategory $category): array => [
                $category->value => InvestorDocument::query()
                    ->published()
                    ->forCategory($category)
                    ->count(),
            ])
            ->all();

        $latestFinancials = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::Financials)
            ->ordered()
            ->limit(3)
            ->get();

        $latestAnnualReport = InvestorDocument::query()
            ->published()
            ->forCategory(InvestorDocumentCategory::AnnualReport)
            ->ordered()
            ->first();

        $seo = $seoService->simple(
            'Investor Relations',
            'Investor relations of BORAK — financial results, annual reports, meetings, dividends and disclosures.',
            route('investors.index'),
            'website',
            [['name' => 'Investor Relations', 'item' => route('investors.index')]],
        )->toArray();

        return view('investors.index', [
            'counts' => $counts,
            'latestFinancials' => $latestFinancials,
            'latestAnnualReport' => $latestAnnualReport,
            'heroImage' => $this->heroImage(),
            'ipoStatus' => (string) config('site.ipo_status'),
            'seo' => $seo,
        ]);
    }

    public function financials(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Financials,
            'Financial Results',
            'Audited and unaudited financial statements published by BORAK.',
            'Financial statements are not published yet',
            'Verified financial statements will be published here once they are supplied by Finance.',
        );
    }

    public function annualReports(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::AnnualReport,
            'Annual Reports',
            'Annual reports of BORAK, including the directors’ report and audited financial statements.',
            'Annual reports are not published yet',
            'Verified annual reports will be published here once they are supplied by Finance.',
        );
    }

    public function agm(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Agm,
            'Annual General Meetings',
            'Notices, agendas and minutes of annual general meetings.',
            'Meeting notices are not published yet',
            'Annual general meeting notices will be published here once they are approved.',
        );
    }

    public function dividends(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Dividend,
            'Dividends',
            'Dividend history and announcements of BORAK.',
            'Dividend history is not published yet',
            'Dividend history will be published here once verified by Finance.',
        );
    }

    public function shareholding(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Shareholding,
            'Shareholding',
            'Shareholding pattern and share information of BORAK.',
            'Shareholding information is not published yet',
            'Shareholding information will be published here once verified by the Company Secretary.',
        );
    }

    public function ipo(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Ipo,
            'IPO',
            'Initial public offering information of BORAK.',
            'IPO documents are not published yet',
            'IPO documents will be published here once verified by the Company Secretary.',
            (string) config('site.ipo_status'),
        );
    }

    public function disclosures(): View
    {
        return $this->renderCategory(
            InvestorDocumentCategory::Disclosure,
            'Disclosures & Notices',
            'Price-sensitive information, notices and other disclosures published by BORAK.',
            'Disclosures are not published yet',
            'Disclosures and notices will be published here once they are approved.',
            null,
            [InvestorDocumentCategory::Notice],
        );
    }

    public function contact(SeoService $seoService): View
    {
        $seo = $seoService->simple(
            'Investor Relations Contact',
            'How to contact BORAK investor relations.',
            route('investors.contact'),
            'website',
            [
                ['name' => 'Investor Relations', 'item' => route('investors.index')],
                ['name' => 'Contact', 'item' => route('investors.contact')],
            ],
        )->toArray();

        return view('investors.contact', [
            'heroImage' => $this->heroImage(),
            'seo' => $seo,
        ]);
    }

    /**
     * Stream a published investor document. Gated documents require a
     * signed-in user; the file itself is streamed from storage and the
     * underlying path is never revealed. A Private file is never
     * downloadable through this route, even when the document itself is
     * published — visibility is the only thing standing between a
     * private upload and the public internet.
     */
    public function download(InvestorDocument $document): StreamedResponse
    {
        abort_unless($document->isPublished(), 404);
        abort_if($document->is_gated && auth()->guest(), 403);

        $media = $document->file;

        abort_unless($media !== null, 404);
        abort_unless($media->isPublic(), 403);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * @param  array<int, InvestorDocumentCategory>  $extraCategories
     */
    private function renderCategory(
        InvestorDocumentCategory $category,
        string $title,
        string $intro,
        string $emptyTitle,
        string $emptyText,
        ?string $notice = null,
        array $extraCategories = [],
    ): View {
        $categories = [$category, ...$extraCategories];

        $documents = InvestorDocument::query()
            ->published()
            ->whereIn('category', array_map(
                static fn (InvestorDocumentCategory $item): string => $item->value,
                $categories,
            ))
            ->ordered()
            ->with('file')
            ->get();

        $url = route($category->hubRoute());

        $seo = app(SeoService::class)->simple(
            $title,
            $intro,
            $url,
            'website',
            [
                ['name' => 'Investor Relations', 'item' => route('investors.index')],
                ['name' => $title, 'item' => $url],
            ],
        )->toArray();

        $isLibrary = $category->usesDocumentLibrary();
        $heroImage = $this->heroImage();

        return view('investors.category', [
            'category' => $category,
            'documents' => $documents,
            'documentLibrary' => $isLibrary,
            'yearGroups' => $isLibrary ? $this->groupDocumentsByYear($documents) : [],
            'heroImage' => $heroImage,
            'heroOverlay' => $heroImage !== null,
            'title' => $title,
            'intro' => $intro,
            'notice' => $notice,
            'emptyTitle' => $emptyTitle,
            'emptyText' => $emptyText,
            'seo' => $seo,
        ]);
    }

    /**
     * Group published documents for the Template A library: fiscal years
     * most-recent-first (the query already orders year desc), each year
     * split into its periods in published order. A document without a year
     * lands in a trailing "Undated" group; a document without a period
     * lists directly under its year, with no bundle heading.
     *
     * @param  Collection<int, InvestorDocument>  $documents
     * @return array<int, array{year: int|null, label: string, anchor: string, count: int, periods: array<int, array{label: string|null, documents: Collection<int, InvestorDocument>}>}>
     */
    private function groupDocumentsByYear(Collection $documents): array
    {
        $groups = [];

        foreach ($documents as $document) {
            $year = $document->year;
            $key = $year ?? 0;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'year' => $year,
                    'label' => $year !== null ? (string) $year : 'Undated',
                    'anchor' => $year !== null ? 'year-'.$year : 'year-undated',
                    'count' => 0,
                    'periods' => [],
                ];
            }

            $groups[$key]['count']++;

            $period = $document->period_label;
            $periodKey = $period ?? '';

            if (! isset($groups[$key]['periods'][$periodKey])) {
                $groups[$key]['periods'][$periodKey] = [
                    'label' => $period,
                    'documents' => collect(),
                ];
            }

            $groups[$key]['periods'][$periodKey]['documents']->push($document);
        }

        foreach ($groups as &$group) {
            $group['periods'] = array_values($group['periods']);
        }

        return array_values($groups);
    }

    /**
     * The hero photograph: the cover of the first featured published
     * project (or the first published one with a cover). Mirrors
     * GovernanceController::heroImage — null when no published
     * project carries a public cover, and the page falls back to the
     * dark navy hero.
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
}
