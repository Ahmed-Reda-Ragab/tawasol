{{--
    The last line of every published page, after the theme's own footer (P1-21, plan §13):
    a "Report this site" link to the abuse report form on Tawasol's own address. Theme
    tokens only, so it fits every theme. It sits at the inline start, away from the
    language switch floating at the inline end.
    $reportUrl (string), $site (SiteContext).
--}}
<div class="border-t border-line bg-page">
    <p class="mx-auto flex max-w-6xl px-6 py-4 text-xs text-muted">
        <a href="{{ $reportUrl }}" rel="nofollow" class="underline-offset-2 transition hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ __('site.report', [], $site->locale->value) }}</a>
    </p>
</div>
