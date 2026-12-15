@php echo '<?xml version="1.0" encoding="UTF-8"?>'; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
    </url>
    <url>
        <loc>{{ route('projects.index') }}</loc>
    </url>
    <url>
        <loc>{{ route('contact') }}</loc>
    </url>
@if ($leadershipUpdatedAt)
    <url>
        <loc>{{ route('company.leadership') }}</loc>
        <lastmod>{{ \Illuminate\Support\Carbon::parse($leadershipUpdatedAt)->toAtomString() }}</lastmod>
    </url>
@endif
@foreach ($companySubpages as $subpage)
    <url>
        <loc>{{ $subpage->canonicalUrl() }}</loc>
@if ($subpage->updated_at)
        <lastmod>{{ $subpage->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
    <url>
        <loc>{{ route('investors.index') }}</loc>
@if ($investorHubUpdatedAt)
        <lastmod>{{ \Illuminate\Support\Carbon::parse($investorHubUpdatedAt)->toAtomString() }}</lastmod>
@endif
    </url>
    <url>
        <loc>{{ route('investors.financials') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.annual-reports') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.agm') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.dividends') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.shareholding') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.ipo') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.disclosures') }}</loc>
    </url>
    <url>
        <loc>{{ route('investors.contact') }}</loc>
    </url>
    <url>
        <loc>{{ route('governance.index') }}</loc>
@if ($governanceHubUpdatedAt)
        <lastmod>{{ \Illuminate\Support\Carbon::parse($governanceHubUpdatedAt)->toAtomString() }}</lastmod>
@endif
    </url>
    <url>
        <loc>{{ route('governance.committees') }}</loc>
    </url>
@foreach ($governanceDocuments as $document)
    <url>
        <loc>{{ $document->governanceUrl() }}</loc>
@if ($document->updated_at)
        <lastmod>{{ $document->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@foreach ($committees as $committee)
    <url>
        <loc>{{ route('governance.committees.show', ['slug' => $committee->slug]) }}</loc>
@if ($committee->updated_at)
        <lastmod>{{ $committee->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@foreach ($pages as $page)
    <url>
        <loc>{{ $page->canonicalUrl() }}</loc>
@if ($page->updated_at)
        <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
