{{--
    The last line of every published page, after the theme's own footer (P1-21, plan §13):
    a "Report this site" link to the abuse report form on Tawasol's own address, and the
    "Made with Tawasol" badge unless the plan includes branding.remove (P4-04). Theme
    tokens only, so it fits every theme. It sits at the inline start, away from the
    buttons floating at the inline end.
    $reportUrl (string), $madeWithUrl (string|null), $site (SiteContext).
--}}
<div class="border-t border-line bg-page">
    <p class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-6 py-4 text-xs text-muted">
        <a href="{{ $reportUrl }}" rel="nofollow" class="underline-offset-2 transition hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ __('site.report', [], $site->locale->value) }}</a>
        @if ($madeWithUrl ?? null)
            <a href="{{ $madeWithUrl }}" rel="noopener" data-made-with class="font-medium underline-offset-2 transition hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ __('site.made_with_badge', [], $site->locale->value) }}</a>
        @endif
    </p>
</div>
