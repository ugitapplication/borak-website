<?php

namespace App\Http\Controllers;

use App\Enums\InvestorDocumentCategory;
use App\Models\InvestorDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorController extends Controller
{
    public function index(): View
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

        $seo = [
            'title' => 'Investor Relations',
            'description' => 'Investor relations of BORAK — financial results, annual reports, meetings, dividends and disclosures.',
            'canonical' => route('investors.index'),
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'Investor Relations',
                    'url' => route('investors.index'),
                    'description' => 'Investor relations of BORAK — financial results, annual reports, meetings, dividends and disclosures.',
                ],
                $this->breadcrumbs([
                    ['name' => 'Investor Relations', 'item' => route('investors.index')],
                ]),
            ],
        ];

        return view('investors.index', [
            'counts' => $counts,
            'latestFinancials' => $latestFinancials,
            'latestAnnualReport' => $latestAnnualReport,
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

    public function contact(): View
    {
        $seo = [
            'title' => 'Investor Relations Contact',
            'description' => 'How to contact BORAK investor relations.',
            'canonical' => route('investors.contact'),
            'og_type' => 'website',
            'structured_data' => [
                $this->breadcrumbs([
                    ['name' => 'Investor Relations', 'item' => route('investors.index')],
                    ['name' => 'Contact', 'item' => route('investors.contact')],
                ]),
            ],
        ];

        return view('investors.contact', [
            'seo' => $seo,
        ]);
    }

    /**
     * Stream a published investor document. Gated documents require a
     * signed-in user; the file itself is streamed from storage and the
     * underlying path is never revealed.
     */
    public function download(InvestorDocument $document): StreamedResponse
    {
        abort_unless($document->isPublished(), 404);
        abort_if($document->is_gated && auth()->guest(), 403);

        $media = $document->file;

        abort_unless($media !== null, 404);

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

        $seo = [
            'title' => $title,
            'description' => $intro,
            'canonical' => $url,
            'og_type' => 'website',
            'structured_data' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => $title,
                    'url' => $url,
                    'description' => $intro,
                ],
                $this->breadcrumbs([
                    ['name' => 'Investor Relations', 'item' => route('investors.index')],
                    ['name' => $title, 'item' => $url],
                ]),
            ],
        ];

        return view('investors.category', [
            'category' => $category,
            'documents' => $documents,
            'title' => $title,
            'intro' => $intro,
            'notice' => $notice,
            'emptyTitle' => $emptyTitle,
            'emptyText' => $emptyText,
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
