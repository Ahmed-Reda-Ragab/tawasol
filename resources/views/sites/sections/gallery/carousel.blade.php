{{--
    Shared · Gallery, carousel (P1-34), for every theme without its own. Styled with the theme tokens only.
    A scroll-snap strip with previous and next buttons (<x-sites.carousel>); without JS it is a
    plain scrollable strip. Each photo links to its full-size image and opens in the lightbox; a
    missing image is an upload placeholder in the preview and left out of public pages.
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
                <x-sites.carousel :label="$content['title'] ?? null" :locale="$locale">
                    @foreach ($photos as $photo)
                        <li class="w-[85%] shrink-0 snap-start sm:w-[45%] lg:w-[31%]">
                            <x-sites.gallery-photo
                                :photo="$photo"
                                :position="$loop->iteration"
                                :locale="$locale"
                                :preview="$site->preview"
                                sizes="(min-width: 1024px) 360px, (min-width: 640px) 45vw, 85vw"
                                image-class="aspect-[4/3] w-full object-cover"
                            />
                        </li>
                    @endforeach
                </x-sites.carousel>
            </x-sites.lightbox>
        </div>
    </x-sites.section>
@endif
