{{--
    One client or partner logo (P1-35), from LogosSection::viewData. Grey until hovered or
    focused. A link to another website opens in a new tab with rel="noopener nofollow". A
    logo without an image (the owner's preview only) is an upload placeholder.

    <x-sites.logo :logo="$logo" :locale="$locale" :preview="$site->preview"
        image-class="h-12 w-auto max-w-40" placeholder-class="h-24 w-40" />
--}}
@props([
    'logo',
    'locale',
    'preview' => false,
    'imageClass' => '',
    'placeholderClass' => '',
])

@php
    $grey = 'object-contain opacity-70 grayscale motion-safe:transition motion-safe:duration-300';
@endphp

@if ($logo['uuid'] === null)
    <x-sites.image :uuid="null" :preview="$preview" class="{{ $placeholderClass }}" />
@elseif ($logo['url'] !== null)
    <a
        href="{{ $logo['url'] }}"
        @if ($logo['external']) target="_blank" rel="noopener nofollow" @endif
        class="group inline-flex rounded-site focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
    >
        <x-sites.image :uuid="$logo['uuid']" :alt="$logo['name']" sizes="160px" class="{{ $imageClass }} {{ $grey }} group-hover:opacity-100 group-hover:grayscale-0 group-focus-visible:opacity-100 group-focus-visible:grayscale-0" />
        @if ($logo['external'])
            <span class="sr-only">{{ __('site.new_tab', [], $locale) }}</span>
        @endif
    </a>
@else
    <x-sites.image :uuid="$logo['uuid']" :alt="$logo['name']" sizes="160px" class="{{ $imageClass }} {{ $grey }} hover:opacity-100 hover:grayscale-0" />
@endif
