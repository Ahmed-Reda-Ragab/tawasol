{{--
    When a certification was issued and when it expires (P2-04): "Issued May 2022 · Expires May 2025".
    Each date is a <time> with its "YYYY-MM" value, isolated with <bdi>.

    $certification (a CertificationCard), $locale.
--}}
@if ($certification->issued !== null || $certification->expires !== null)
    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
        @if ($certification->issued !== null)
            <span>{{ __('site.profile.issued', [], $locale) }} <time datetime="{{ $certification->issuedDate }}"><bdi>{{ $certification->issued }}</bdi></time></span>
        @endif
        @if ($certification->issued !== null && $certification->expires !== null)
            <span aria-hidden="true">·</span>
        @endif
        @if ($certification->expires !== null)
            <span>{{ __('site.profile.expires', [], $locale) }} <time datetime="{{ $certification->expiryDate }}"><bdi>{{ $certification->expires }}</bdi></time></span>
        @endif
    </p>
@endif
