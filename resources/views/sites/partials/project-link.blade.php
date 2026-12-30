{{--
    The "View project" link of a portfolio project (P1-34), when it has one. The project title
    is added for screen readers, so every link names its project. A link to another website
    opens in a new tab with rel="noopener" and says so.

    $project (from PortfolioSection::viewData), $locale.
--}}
@if ($project['url'] !== null)
    <a
        href="{{ $project['url'] }}"
        @if ($project['external']) target="_blank" rel="noopener" @endif
        class="mt-auto inline-flex items-center gap-1.5 self-start rounded-site text-sm font-semibold text-primary-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
    >
        {{ __('site.portfolio.view', [], $locale) }}
        @if ($project['title'] !== '')
            <span class="sr-only">: {{ $project['title'] }}</span>
        @endif
        @if ($project['external'])
            <span class="sr-only">{{ __('site.new_tab', [], $locale) }}</span>
        @endif
        <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
    </a>
@endif
