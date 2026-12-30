{{--
    A location's address, phone and map link (P3-15), for the Location and Working Hours
    section. The phone is a tel: link read left to right; the map link opens in a new tab and
    says so. $location (LocationCard), $locale (code).
--}}
<div class="flex flex-col gap-2 text-sm">
    @if ($location->address !== null)
        <p dir="auto" class="flex items-start gap-2 text-muted">
            <x-ui.icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-primary" />
            <span>{{ $location->address }}</span>
        </p>
    @endif
    @if ($location->phone !== null)
        <p class="flex items-center gap-2">
            <x-ui.icon name="phone" class="size-4 shrink-0 text-primary" />
            <a href="tel:{{ $location->phone }}" dir="ltr" class="font-medium hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $location->phoneDisplay ?? $location->phone }}</a>
        </p>
    @endif
    @if (is_string($location->mapUrl) && str_starts_with($location->mapUrl, 'https://'))
        <a
            href="{{ $location->mapUrl }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 self-start font-semibold text-primary-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
            {{ __('site.locations.map', [], $locale) }}
            <span class="sr-only">: {{ $location->name }} {{ __('site.new_tab', [], $locale) }}</span>
            <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
        </a>
    @endif
</div>
