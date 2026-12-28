{{--
    Shared · Logos, row (P1-35), for every theme without its own. Styled with the theme tokens only.
    Client and partner logos in one centred row that wraps, grey until hovered or focused
    (<x-sites.logo>). A logo without an image is an upload placeholder in the preview and left
    out of public pages; without any logo, the section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($logos !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-14 sm:py-20">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" align="center" />

            @if ($logos === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.logos.empty', [], $locale) }}</p>
            @else
                <ul role="list" class="flex flex-wrap items-center justify-center gap-x-10 gap-y-8 sm:gap-x-14">
                    @foreach ($logos as $logo)
                        <li class="flex items-center">
                            <x-sites.logo :logo="$logo" :locale="$locale" :preview="$site->preview" image-class="h-10 w-auto max-w-40 sm:h-12" placeholder-class="h-24 w-40" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
