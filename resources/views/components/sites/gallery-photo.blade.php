{{--
    One gallery photo (P1-34), from GallerySection::viewData. With an image it links to the
    full-size (lg) conversion and opens in the <x-sites.lightbox> around it; without one
    (the owner's preview only) it is an upload placeholder. The caption is the owner's words.

    <x-sites.gallery-photo :photo="$photo" :position="$loop->iteration" :locale="$locale" :preview="$site->preview"
        sizes="50vw" image-class="aspect-square w-full object-cover" />

    imageClass sizes the image and placeholderClass the placeholder (imageClass when not given).
--}}
@props([
    'photo',
    'position',
    'locale',
    'preview' => false,
    'sizes' => '100vw',
    'imageClass' => '',
    'placeholderClass' => null,
])

<figure {{ $attributes->class('flex flex-col gap-2') }}>
    @if ($photo['image'] !== null)
        <a href="{{ $photo['image']->full }}" data-lightbox-item data-caption="{{ $photo['caption'] }}" x-on:click.prevent="openImage($el)" @if ($photo['alt'] === '') aria-label="{{ __('site.gallery.open', ['position' => $position], $locale) }}" @endif class="group block overflow-hidden rounded-site focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            <x-sites.image :uuid="$photo['uuid']" :alt="$photo['alt']" :sizes="$sizes" class="{{ $imageClass }} motion-safe:transition motion-safe:duration-500 motion-safe:group-hover:scale-105" />
        </a>
    @else
        <x-sites.image :uuid="null" :preview="$preview" class="{{ $placeholderClass ?? $imageClass }}" />
    @endif

    @if ($photo['caption'] !== '')
        <figcaption dir="auto" class="text-sm text-muted">{{ $photo['caption'] }}</figcaption>
    @endif
</figure>
