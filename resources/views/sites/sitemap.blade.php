{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
{{--
    sitemap.xml of a published website (P1-10): its page in each language, with hreflang
    alternates when there are two. $urls: URL by locale code; $lastModified: ISO 8601 or null.
    The XML declaration stays on the first line: nothing may come before it.
--}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url }}</loc>
@if ($lastModified)
        <lastmod>{{ $lastModified }}</lastmod>
@endif
@if (count($urls) > 1)
@foreach ($urls as $alternateLocale => $alternateUrl)
        <xhtml:link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}"/>
@endforeach
@endif
    </url>
@endforeach
</urlset>
