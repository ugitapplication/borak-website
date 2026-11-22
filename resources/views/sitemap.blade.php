{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
    </url>
    <url>
        <loc>{{ route('projects.index') }}</loc>
    </url>
@if ($companyProfile)
    <url>
        <loc>{{ route('company.index') }}</loc>
@if ($companyProfile->updated_at)
        <lastmod>{{ $companyProfile->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endif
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
@foreach ($investorDocuments as $document)
    <url>
        <loc>{{ $document->downloadUrl() }}</loc>
@if ($document->updated_at)
        <lastmod>{{ $document->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
    <url>
        <loc>{{ route('governance.index') }}</loc>
@if ($governanceHubUpdatedAt)
        <lastmod>{{ \Illuminate\Support\Carbon::parse($governanceHubUpdatedAt)->toAtomString() }}</lastmod>
@endif
    </url>
    <url>
        <loc>{{ route('governance.committees') }}</loc>
    </url>
    <url>
        <loc>{{ route('governance.policies') }}</loc>
    </url>
    <url>
        <loc>{{ route('governance.compliance') }}</loc>
    </url>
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
        <loc>{{ url('/'.$page->slug) }}</loc>
@if ($page->updated_at)
        <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@foreach ($projects as $project)
    <url>
        <loc>{{ $project->publicUrl() }}</loc>
@if ($project->updated_at)
        <lastmod>{{ $project->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
