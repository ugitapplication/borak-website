@php echo '<?xml version="1.0" encoding="UTF-8"?>'; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($investorDocuments as $document)
    <url>
        <loc>{{ $document->downloadUrl() }}</loc>
@if ($document->updated_at)
        <lastmod>{{ $document->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
