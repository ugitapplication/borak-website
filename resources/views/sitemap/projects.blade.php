@php echo '<?xml version="1.0" encoding="UTF-8"?>'; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($projects as $project)
    <url>
        <loc>{{ $project->publicUrl() }}</loc>
@if ($project->updated_at)
        <lastmod>{{ $project->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
