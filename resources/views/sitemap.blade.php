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
