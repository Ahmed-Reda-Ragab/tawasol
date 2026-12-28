{{--
    Shared · Gallery, masonry (P1-34), for every theme without its own. Styled with the theme tokens only.
    Photos at their own proportions in CSS columns (no JS), which follow the page direction. Each
    photo links to its full-size image and opens in the lightbox; a missing image is an upload
    placeholder in the preview and left out of public pages.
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
                <ul role="list" class="columns-2 gap-4 sm:columns-3">
                    @foreach ($photos as $photo)
                        <li class="mb-4 break-inside-avoid">
                            <x-sites.gallery-photo
                                :photo="$photo"
                                :position="$loop->iteration"
                                :locale="$locale"
                                :preview="$site->preview"
                                sizes="(min-width: 1152px) 384px, (min-width: 640px) 33vw, 50vw"
                                image-class="h-auto w-full"
                                placeholder-class="aspect-[4/5] w-full"
                            />
                        </li>
                    @endforeach
                </ul>
            </x-sites.lightbox>
        </div>
    </x-sites.section>
@endif
