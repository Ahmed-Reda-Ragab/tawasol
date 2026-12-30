{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
{{--
    sitemap.xml of the app's own domain (SitemapController).
    $pages: list of URLs; $websites: each with urls (by locale, the default first) and lastModified.
    The XML declaration stays on the first line: nothing may come before it.
--}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $page)
    <url>
        <loc>{{ $page }}</loc>
    </url>
@endforeach
@foreach ($websites as $website)
@foreach ($website['urls'] as $url)
    <url>
        <loc>{{ $url }}</loc>
@if ($website['lastModified'])
        <lastmod>{{ $website['lastModified'] }}</lastmod>
@endif
@if (count($website['urls']) > 1)
@foreach ($website['urls'] as $alternateLocale => $alternateUrl)
        <xhtml:link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ \Illuminate\Support\Arr::first($website['urls']) }}"/>
@endif
    </url>
@endforeach
@endforeach
</urlset>
