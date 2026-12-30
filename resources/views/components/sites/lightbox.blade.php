{{--
    The gallery lightbox (P1-34, siteLightbox in resources/js/site/lightbox.js). Every link
    in the slot marked data-lightbox-item (with data-caption) opens its full-size image in
    a modal dialog instead of navigating; without JS the link opens the image itself.

    The native modal <dialog> keeps focus inside and the page behind it inert, Escape
    closes it and focus returns to the link. Previous and next, the arrow keys and a
    swipe follow the reading direction. The dialog takes the inverted tone, so it is
    dark on a light theme whatever the section's own tone.

    <x-sites.lightbox :locale="$site->locale->value" :enabled="$hasImages">
        <a href="{{ $image->full }}" data-lightbox-item data-caption="…" x-on:click.prevent="openImage($el)">…</a>
    </x-sites.lightbox>

    enabled: false prints only the slot (a preview with placeholders and no image yet).
--}}
@props([
    'locale',
    'enabled' => true,
])

@php
    $iconButton = 'inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-ink transition hover:border-primary hover:text-primary-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
@endphp

<div @if ($enabled) x-data="siteLightbox" data-lightbox @endif {{ $attributes }}>
    {{ $slot }}

    @if ($enabled)
        <dialog
            x-ref="dialog"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('site.gallery.viewer', [], $locale) }}"
            data-tone="inverted"
            x-on:keydown="onKeydown($event)"
            x-on:close="restoreFocus()"
            class="m-0 h-dvh max-h-none w-full max-w-none bg-page/95 p-0 text-ink backdrop:bg-transparent"
        >
            <div x-on:click.self="closeImage()" class="flex h-full flex-col gap-3 p-4 sm:p-6">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-sm text-muted" aria-live="polite"><bdi x-text="position"></bdi></p>

                    <button type="button" x-on:click="closeImage()" class="{{ $iconButton }}">
                        <span class="sr-only">{{ __('site.gallery.close', [], $locale) }}</span>
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div
                    x-on:click.self="closeImage()"
                    x-on:touchstart.passive="onTouchStart($event)"
                    x-on:touchend="onTouchEnd($event)"
                    class="flex min-h-0 flex-1 items-center gap-2 sm:gap-4"
                >
                    <button type="button" x-show="images.length > 1" x-on:click="showPrevious()" class="{{ $iconButton }}">
                        <span class="sr-only">{{ __('site.gallery.previous', [], $locale) }}</span>
                        <svg class="size-5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    </button>

                    <figure x-on:click.self="closeImage()" class="flex h-full min-w-0 flex-1 flex-col items-center justify-center gap-3">
                        <img x-bind:src="current.src" x-bind:alt="current.alt" alt="" class="min-h-0 max-w-full flex-1 rounded-site object-contain">
                        <figcaption x-show="current.caption !== ''" x-text="current.caption" dir="auto" class="max-w-prose text-center text-sm text-muted"></figcaption>
                    </figure>

                    <button type="button" x-show="images.length > 1" x-on:click="showNext()" class="{{ $iconButton }}">
                        <span class="sr-only">{{ __('site.gallery.next', [], $locale) }}</span>
                        <svg class="size-5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>
                </div>
            </div>
        </dialog>
    @endif
</div>
