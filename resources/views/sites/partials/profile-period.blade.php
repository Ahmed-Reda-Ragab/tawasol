{{--
    The dates of a job or a degree in a profile section (P2-04): "March 2021 – Present",
    "2012 – 2016" or a single date. Each date is a <time> with its machine-readable value,
    and is isolated with <bdi> so its digits keep their order on an Arabic page.

    $start, $startDate (or null for none), $end, $endDate (or null), $current (bool), $locale.
--}}
@if ($start !== null || $end !== null || $current)
    <p class="text-sm font-semibold text-accent-ink">
        @if ($start !== null)
            <time datetime="{{ $startDate }}"><bdi>{{ $start }}</bdi></time>
        @endif
        @if ($start !== null && ($current || $end !== null))
            <span aria-hidden="true">–</span>
            <span class="sr-only">{{ __('site.profile.until', [], $locale) }}</span>
        @endif
        @if ($current)
            <span>{{ __('site.profile.present', [], $locale) }}</span>
        @elseif ($end !== null)
            <time datetime="{{ $endDate }}"><bdi>{{ $end }}</bdi></time>
        @endif
    </p>
@endif
