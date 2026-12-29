{{--
    The head of a published page (P1-10, plan §5.10, P2-10): $seo is a PageSeo. Every value
    is escaped here; the JSON-LD is printed raw because PageSeo encoded it with every
    HTML-special character escaped (JSON_HEX_TAG…), so it cannot close the script tag.
--}}
<title>{{ $seo->title }}</title>
@if (filled($seo->description))
    <meta name="description" content="{{ $seo->description }}">
@endif
<meta name="robots" content="{{ $seo->indexable ? 'index, follow' : 'noindex, nofollow' }}">
<link rel="canonical" href="{{ $seo->canonical }}">
@foreach ($seo->alternates as $alternate)
    <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}">
@endforeach
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $seo->siteName }}">
<meta property="og:title" content="{{ $seo->title }}">
@if (filled($seo->description))
    <meta property="og:description" content="{{ $seo->description }}">
@endif
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:locale" content="{{ $seo->ogLocale }}">
@foreach ($seo->ogLocaleAlternates as $ogLocale)
    <meta property="og:locale:alternate" content="{{ $ogLocale }}">
@endforeach
@if (filled($seo->image))
    <meta property="og:image" content="{{ $seo->image }}">
@endif
<meta name="twitter:card" content="{{ filled($seo->image) ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo->title }}">
@if (filled($seo->description))
    <meta name="twitter:description" content="{{ $seo->description }}">
@endif
@if (filled($seo->image))
    <meta name="twitter:image" content="{{ $seo->image }}">
@endif
@foreach ($seo->icons as $icon)
    <link rel="{{ $icon['rel'] }}" type="image/png" sizes="{{ $icon['sizes'] }}" href="{{ $icon['url'] }}">
@endforeach
@if (filled($seo->verification))
    <meta name="google-site-verification" content="{{ $seo->verification }}">
@endif
<script type="application/ld+json">{!! $seo->jsonLd !!}</script>
