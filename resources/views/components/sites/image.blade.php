{{--
    A library image on a website (P1-27). Sections store only the image's uuid; ImageSet
    resolves it, usually from the page's single preload query. The <img> lists every
    webp conversion in srcset and carries the size of src, so the page does not jump.

    An empty or unknown image prints nothing on a public page. In the owner's preview it
    prints a placeholder that asks for an upload, drawn with the theme's tokens, in the
    page language (SectionRenderer renders sections in it). An image whose conversions
    are still queued is left out of a public page; the preview shows its original
    through the owner-only route, without srcset (ImageSet).

    <x-sites.image :uuid="$content['image'] ?? null" :alt="$content['image_alt'] ?? ''"
        sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded-site" :preview="$site->preview" />

    An image that is not in the website library comes ready instead of as a uuid: pass it as
    :image (a SiteImage, or a profile project's ProfileImage or a service's ServiceImage, which have the same parts).
    <x-sites.image :image="$project->mainImage()" :alt="…" sizes="…" :preview="$site->preview" />
--}}
@props([
    'uuid' => null,
    'image' => null,
    'alt' => '',
    'sizes' => '100vw',
    'loading' => 'lazy',
    'preview' => false,
])

@php
    $image = match (true) {
        $image instanceof \App\Modules\Sites\DTOs\SiteImage, $image instanceof \App\Modules\Profile\DTOs\ProfileImage, $image instanceof \App\Modules\Catalog\DTOs\ServiceImage => $image,
        is_string($uuid) && $uuid !== '' => app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid),
        default => null,
    };
@endphp

@if ($image !== null)
    <img src="{{ $image->src }}"@if ($image->srcset !== '') srcset="{{ $image->srcset }}" sizes="{{ $sizes }}"@endif width="{{ $image->width }}" height="{{ $image->height }}" loading="{{ $loading }}" decoding="async" alt="{{ $alt }}" {{ $attributes }}>
@elseif ($preview)
    <div {{ $attributes->class('flex flex-col items-center justify-center gap-2 border border-dashed border-line bg-surface p-6 text-center text-sm text-muted rounded-site') }}>
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
        </svg>
        <span>{{ __('media.placeholder') }}</span>
    </div>
@endif
