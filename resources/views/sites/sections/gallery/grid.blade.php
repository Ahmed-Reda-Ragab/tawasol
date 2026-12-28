{{--
    Shared · Gallery, grid (P1-34), for every theme without its own. Styled with the theme tokens only.
    Square crops in a responsive grid. Each photo links to its full-size image and opens in the
    lightbox; a missing image is an upload placeholder in the preview and left out of public pages.
--}}
@php
    $locale = $site->locale->value;
    $hasImages = collect($photos)->contains(fn (array $photo): bool => $photo['image'] !== null);
@endphp

@if ($photos !== [])
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" />

            <x-sites.lightbox :locale="$locale" :enabled="$hasImages">
                <ul role="list" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                    @foreach ($photos as $photo)
                        <li>
                            <x-sites.gallery-photo
                                :photo="$photo"
                                :position="$loop->iteration"
                                :locale="$locale"
                                :preview="$site->preview"
                                sizes="(min-width: 1152px) 384px, (min-width: 640px) 33vw, 50vw"
                                image-class="aspect-square w-full object-cover"
                            />
                        </li>
                    @endforeach
                </ul>
            </x-sites.lightbox>
        </div>
    </x-sites.section>
@endif
