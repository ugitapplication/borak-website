<?php

namespace App\Http\Controllers;

use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\Project;
use App\Support\Seo\SeoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorController extends Controller
{
    public function index(SeoService $seoService): View
    {
        $counts = InvestorDocument::query()
            ->published()
            ->whereNotNull('media_id')
            ->join('investor_document_types', 'investor_documents.type_id', '=', 'investor_document_types.id')
            ->groupBy('investor_document_types.slug')
            ->selectRaw('investor_document_types.slug as slug, count(*) as aggregate')
            ->pluck('aggregate', 'slug')
            ->all();

        $latestFinancials = InvestorDocument::query()
            ->published()
            ->whereNotNull('media_id')
            ->forHub(InvestorDocumentType::HUB_FINANCIALS)
            ->ordered()
            ->limit(3)
            ->get();

        $latestAnnualReport = InvestorDocument::query()
            ->published()
            ->whereNotNull('media_id')
            ->forHub(InvestorDocumentType::HUB_ANNUAL_REPORTS)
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
            'seo' => $seo,
        ]);
    }

    public function financials(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_FINANCIALS,
            'Financial Results',
            'Audited and unaudited financial statements published by BORAK.',
            'Financial statements are not published yet',
            'Verified financial statements will be published here once they are supplied by Finance.',
        );
    }

    public function annualReports(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_ANNUAL_REPORTS,
            'Annual Reports',
            'Annual reports of BORAK, including the directors’ report and audited financial statements.',
            'Annual reports are not published yet',
            'Verified annual reports will be published here once they are supplied by Finance.',
        );
    }

    public function agm(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_AGM,
            'Annual General Meetings',
            'Notices, agendas and minutes of annual general meetings.',
            'No meetings are published yet',
            'Annual general meeting details will be published here once they are approved.',
        );
    }

    public function dividends(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_DIVIDENDS,
            'Dividends',
            'Dividend history and announcements of BORAK.',
            'Dividend history is not published yet',
            'Dividend history will be published here once verified by Finance.',
        );
    }

    public function shareholding(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_SHAREHOLDING,
            'Shareholding',
            'Shareholding pattern and share information of BORAK.',
            'Shareholding information is not published yet',
            'Shareholding information will be published here once verified by the Company Secretary.',
        );
    }

    public function ipo(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_IPO,
            'IPO',
            'Initial public offering information of BORAK.',
            'IPO documents are not published yet',
            'IPO documents will be published here once verified by the Company Secretary.',
        );
    }

    public function disclosures(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_DISCLOSURES,
            'Disclosures & Notices',
            'Notices and other disclosures published by BORAK.',
            'Disclosures are not published yet',
            'Disclosures and notices will be published here once they are approved.',
        );
    }

    public function priceSensitive(): View
    {
        return $this->renderCategory(
            InvestorDocumentType::HUB_PRICE_SENSITIVE,
            'Price Sensitive Information',
            'Price-sensitive information notices published by BORAK.',
            'Price sensitive information is not published yet',
            'Price-sensitive information will be published here once BORAK is listed.',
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
        $media = $this->resolvePublicFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Open a published investor document in the browser's own PDF
     * viewer (new tab). The exact same checks as download: published,
     * public file, and the sign-in gate. Preview is never a way around
     * the gate — only the presentation differs (inline, not attachment).
     */
    public function preview(InvestorDocument $document): StreamedResponse
    {
        $media = $this->resolvePublicFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$media->original_name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Stream a published meeting's notice PDF. The exact same checks
     * as the main file: published, public file, and the sign-in gate.
     */
    public function noticeDownload(InvestorDocument $document): StreamedResponse
    {
        $media = $this->resolvePublicNoticeFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Open a published meeting's notice PDF in the browser's own PDF
     * viewer (new tab). Same checks as notice download.
     */
    public function noticePreview(InvestorDocument $document): StreamedResponse
    {
        $media = $this->resolvePublicNoticeFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$media->original_name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * The shared gate for the notice file: the document must be
     * published, the notice file must exist and be public.
     */
    private function resolvePublicNoticeFile(InvestorDocument $document): Media
    {
        abort_unless($document->isPublished(), 404);
        abort_if($document->is_gated && auth()->guest(), 403);

        $media = $document->noticeFile;

        abort_unless($media !== null, 404);
        abort_unless($media->isPublic(), 403);

        return $media;
    }

    /**
     * Admin download of a document, published or not. The only gate is
     * the `investor_documents.view` permission — the same gate the
     * Filament list uses — so an editor can check the PDF they attached
     * to a draft instead of getting the public route's 404. File
     * visibility does not block an admin: visibility protects the file
     * from the public internet, not from an authorised editor. The
     * public download route keeps its published check untouched.
     */
    public function adminDownload(InvestorDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        $media = $this->resolveAdminFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Admin preview of a document, published or not — the same
     * permission-checked file access as adminDownload, served inline
     * in the browser's own PDF viewer.
     */
    public function adminPreview(InvestorDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        $media = $this->resolveAdminFile($document);

        $disk = Storage::disk($media->disk);

        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$media->original_name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * The file behind a document for an authorised admin: the record
     * must have a file attached. Published state and file visibility
     * are deliberately not checked here — the `view` gate is the check.
     */
    private function resolveAdminFile(InvestorDocument $document): Media
    {
        $media = $document->file;

        abort_unless($media !== null, 404);

        return $media;
    }

    /**
     * The shared gate for download and preview: the document must be
     * published, the file must exist and be public.
     */
    private function resolvePublicFile(InvestorDocument $document): Media
    {
        abort_unless($document->isPublished(), 404);
        abort_if($document->is_gated && auth()->guest(), 403);

        $media = $document->file;

        abort_unless($media !== null, 404);
        abort_unless($media->isPublic(), 403);

        return $media;
    }

    private function renderCategory(
        string $hub,
        string $title,
        string $intro,
        string $emptyTitle,
        string $emptyText,
        ?string $notice = null,
    ): View {
        $search = trim((string) request()->query('q', ''));
        $requestedType = (string) request()->query('type', '');

        // Types that actually have published documents on this page:
        // the type filter only ever offers a choice that leads somewhere.
        // The select hides entirely when a hub has a single type.
        $filterTypes = InvestorDocumentType::query()
            ->where('hub', $hub)
            ->whereHas('documents', fn (Builder $query): Builder => $query->published()->whereNotNull('media_id'))
            ->ordered()
            ->get(['id', 'name', 'slug']);

        $activeType = $filterTypes->contains('slug', $requestedType) ? $requestedType : null;

        // Year-grouped hubs list dated announcements newest-first; the
        // library hubs keep their fiscal-year ordering.
        $isYearGrouped = in_array($hub, InvestorDocumentType::YEAR_GROUPED_HUBS, true);

        $query = InvestorDocument::query()
            ->published()
            ->whereNotNull('media_id')
            ->forHub($hub)
            ->when($search !== '', fn (Builder $query): Builder => $query->where('title', 'like', '%'.$search.'%'))
            ->when($activeType !== null, fn (Builder $query): Builder => $query->forTypeSlug($activeType));

        if ($isYearGrouped) {
            // Newest document first by the date on the document itself;
            // the site publish date only breaks ties (and covers rows
            // without a document date).
            $query->orderByDesc('document_date')->orderByDesc('published_at')->orderByDesc('id');
        } elseif ($hub === InvestorDocumentType::HUB_AGM) {
            // Meetings newest first by the meeting date itself. Rows
            // without one (filed before meeting facts existed) sort
            // after dated rows, then by publish date.
            $query->orderByRaw('meeting_date IS NULL')->orderByDesc('meeting_date')->orderByDesc('published_at')->orderByDesc('id');
        } else {
            $query->ordered();
        }

        $documents = $query
            ->with(['file', 'noticeFile', 'type'])
            ->get();

        $url = route(InvestorDocumentType::HUB_ROUTES[$hub]);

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

        $isLibrary = in_array($hub, InvestorDocumentType::LIBRARY_HUBS, true);
        $heroImage = $this->heroImage();

        return view('investors.category', [
            'documents' => $documents,
            'documentLibrary' => $isLibrary || $isYearGrouped,
            'meetingTable' => $hub === InvestorDocumentType::HUB_AGM,
            'yearGroups' => $isLibrary ? $this->groupDocumentsByFiscalYear($documents) : ($isYearGrouped ? $this->groupDocumentsByYear($documents) : []),
            'groupTitle' => $isYearGrouped ? 'Year' : 'Fiscal year',
            'filterTypes' => $filterTypes,
            'search' => $search,
            'activeType' => $activeType,
            'hasActiveFilters' => $search !== '' || $activeType !== null,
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
     * Group published documents for the Template A library: fiscal-year
     * ranges most-recent-first (the query already orders by fiscal-year
     * start desc), each range in published order. A document without a
     * fiscal year lands in a trailing "Undated" group.
     *
     * @param  Collection<int, InvestorDocument>  $documents
     * @return array<int, array{fiscal_year_start: int|null, label: string, anchor: string, count: int, documents: Collection<int, InvestorDocument>}>
     */
    private function groupDocumentsByFiscalYear(Collection $documents): array
    {
        $groups = [];

        foreach ($documents as $document) {
            $start = $document->fiscal_year_start;
            $key = $start ?? 0;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'fiscal_year_start' => $start,
                    'label' => $start !== null ? $document->fiscalYearLabel() : 'Undated',
                    'anchor' => $start !== null ? 'year-'.$start.'-'.($start + 1) : 'year-undated',
                    'count' => 0,
                    'documents' => collect(),
                ];
            }

            $groups[$key]['count']++;
            $groups[$key]['documents']->push($document);
        }

        return array_values($groups);
    }

    /**
     * Group published documents for a year-grouped library: calendar
     * years most-recent-first (the query already orders by document
     * date desc), each year in document order. Price-sensitive notices
     * are dated announcements, so the year on the document itself is
     * the grouping — never a fiscal-year range, and never the day it
     * was published on this site: an old notice uploaded today still
     * belongs to its own year.
     *
     * @param  Collection<int, InvestorDocument>  $documents
     * @return array<int, array{year: int|null, label: string, anchor: string, count: int, documents: Collection<int, InvestorDocument>}>
     */
    private function groupDocumentsByYear(Collection $documents): array
    {
        $groups = [];

        foreach ($documents as $document) {
            $year = $document->displayDate()?->year;
            $key = $year ?? 0;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'year' => $year,
                    'label' => $year !== null ? (string) $year : 'Undated',
                    'anchor' => $year !== null ? 'year-'.$year : 'year-undated',
                    'count' => 0,
                    'documents' => collect(),
                ];
            }

            $groups[$key]['count']++;
            $groups[$key]['documents']->push($document);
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

