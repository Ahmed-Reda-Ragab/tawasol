{{--
    Shared · Location and Working Hours, list (P3-15), for every theme without its own. Styled
    with the theme tokens only. One row per location: its name, address, phone and map link on
    the start side, and its hours on the end side (below on small screens), with consecutive
    days that share their hours on one line. Without locations the section is left out, except
    in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-5xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_locations', [], $locale) }}</p>
            @else
                <ul role="list" class="flex flex-col divide-y divide-line border-y border-line">
                    @foreach ($items as $location)
                        <li class="grid gap-6 py-6 md:grid-cols-2 md:gap-10">
                            <div class="flex flex-col gap-3">
                                <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $location->name }}</h3>
                                @include('sites.partials.location-details', ['location' => $location, 'locale' => $locale])
                            </div>
                            @if ($location->hasHours())
                                @include('sites.partials.opening-hours', ['location' => $location, 'timezone' => $timezone, 'locale' => $locale, 'compact' => true])
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
