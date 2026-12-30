{{--
    A carousel for website sections (P1-34, P1-35): a strip of items on CSS scroll-snap
    with previous and next buttons (siteCarousel, resources/js/site/carousel.js).

    Without JS it is a plain strip that scrolls by touch, trackpad or keyboard (the strip
    takes focus), and the buttons stay hidden. "Next" follows the reading direction and
    its arrow is mirrored in RTL. No autoplay; no smooth scrolling under reduced motion.

    The slot holds the <li> items; give each a width, shrink-0 and snap-start.

    <x-sites.carousel :label="$content['title'] ?? null" :locale="$site->locale->value">
        <li class="w-[85%] shrink-0 snap-start sm:w-[45%] lg:w-[31%]">…</li>
    </x-sites.carousel>
--}}
@props([
    'label' => null,
    'locale',
])

@php
    $buttons = [
        'previous' => ['action' => 'goPrevious()', 'disabled' => 'atStart', 'path' => 'M15.75 19.5 8.25 12l7.5-7.5'],
        'next' => ['action' => 'goNext()', 'disabled' => 'atEnd', 'path' => 'm8.25 4.5 7.5 7.5-7.5 7.5'],
    ];
@endphp

<div
    x-data="siteCarousel"
    role="region"
    aria-roledescription="{{ __('site.carousel.name', [], $locale) }}"
    @if (filled($label)) aria-label="{{ $label }}" @endif
    {{ $attributes->class('flex flex-col gap-4') }}
>
    <ul
        x-ref="track"
        x-on:scroll.passive="update()"
        tabindex="0"
        role="list"
        class="flex snap-x snap-mandatory gap-5 overflow-x-auto overscroll-x-contain pb-3 [scrollbar-width:thin] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
    >
        {{ $slot }}
    </ul>

    <div hidden x-bind:hidden="!scrollable" class="flex justify-end gap-2">
        @foreach ($buttons as $direction => $button)
            <button
                type="button"
                x-on:click="{{ $button['action'] }}"
                x-bind:aria-disabled="{{ $button['disabled'] }}.toString()"
                class="inline-flex size-11 items-center justify-center rounded-full border border-line bg-surface text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary aria-disabled:cursor-default aria-disabled:opacity-40 aria-disabled:hover:border-line aria-disabled:hover:text-ink"
            >
                <span class="sr-only">{{ __("site.carousel.{$direction}", [], $locale) }}</span>
                <svg class="size-5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $button['path'] }}" /></svg>
            </button>
        @endforeach
    </div>
</div>
