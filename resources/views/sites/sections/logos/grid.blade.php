{{--
    Shared · Logos, grid (P1-35), for every theme without its own. Styled with the theme tokens only.
    Client and partner logos in equal tiles, grey until hovered or focused (<x-sites.logo>).
    A logo without an image is an upload placeholder in the preview and left out of public
    pages; without any logo, the section is left out except in the preview.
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
                <ul role="list" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($logos as $logo)
                        <li class="flex aspect-[3/2] items-center justify-center rounded-site border border-line bg-surface p-4 sm:p-6">
                            <x-sites.logo :logo="$logo" :locale="$locale" :preview="$site->preview" image-class="max-h-14 w-auto max-w-full" placeholder-class="size-full" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
