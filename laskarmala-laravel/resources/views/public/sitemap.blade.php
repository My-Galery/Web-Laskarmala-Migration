<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($entries as $entry)
    <url>
        <loc>{{ $entry['loc'] }}</loc>
        @if($entry['lastModified'])<lastmod>{{ $entry['lastModified'] }}</lastmod>@endif
        @if($entry['changeFrequency'])<changefreq>{{ $entry['changeFrequency'] }}</changefreq>@endif
        <priority>{{ $entry['priority'] }}</priority>
    </url>
@endforeach
</urlset>
