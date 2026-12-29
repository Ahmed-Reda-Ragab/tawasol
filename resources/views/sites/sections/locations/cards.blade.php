{{--
    Shared · Location and Working Hours, cards (P3-15), for every theme without its own. Styled
    with the theme tokens only. A card per location: its name, address, phone, a map link and
    the hours of every weekday, today's marked in the browser. Without locations the section is
    left out, except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($items !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            @if ($items === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_locations', [], $locale) }}</p>
            @else
                <ul role="list" @class(['grid gap-6', 'sm:grid-cols-2' => count($items) > 1, 'lg:grid-cols-3' => count($items) > 2, 'mx-auto w-full max-w-xl' => count($items) === 1])>
                    @foreach ($items as $location)
                        <li class="flex flex-col gap-5 rounded-site border border-line bg-surface p-6">
                            <h3 dir="auto" class="font-heading text-lg font-semibold text-balance">{{ $location->name }}</h3>
                            @include('sites.partials.location-details', ['location' => $location, 'locale' => $locale])
                            @if ($location->hasHours())
                                <div class="border-t border-line pt-4">
                                    @include('sites.partials.opening-hours', ['location' => $location, 'timezone' => $timezone, 'locale' => $locale, 'compact' => false])
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
