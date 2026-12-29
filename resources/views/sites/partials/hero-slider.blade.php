{{--
    The hero slider (P2-19), shared by its two layouts: $mode is "fade" (the slides lie on top
    of each other and cross-fade) or "slide" (a scroll-snap strip visitors can also swipe).
    siteSlider (resources/js/site/slider.js) moves between them with the arrows, the dots and
    the arrow keys, which follow the reading direction; the arrows are mirrored in RTL.

    Autoplay runs only when the owner turned it on (data-autoplay), never under
    prefers-reduced-motion, and pauses while the pointer or the focus is inside; a button
    pauses and resumes it. Transitions are off under reduced motion (motion-reduce:*).

    Every slide fills the same grid cell or strip height, so changing slides never moves the
    page. The first slide's image loads eagerly with high priority, the others lazily. Each
    slide's image sits under an overlay of the text colour and its text takes the page colour,
    so the pair stays readable in every tone; without an image the overlay is solid, and the
    preview shows where to upload one. Without JS the first slide shows ("fade") or the strip
    scrolls by touch ("slide"), and the controls stay hidden.

    Expects the section view's variables ($slides, $autoplay, $interval, $anchor, $tone,
    $sectionId, $site) and $mode.
--}}
@php
    $locale = $site->locale->value;
    $fade = $mode === 'fade';
    $total = count($slides);
    $trackId = $anchor.'-slides';
    $control = 'inline-flex size-11 items-center justify-center rounded-full bg-page text-ink shadow-sm transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-page motion-reduce:transition-none';
@endphp

@if ($slides !== [])
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="relative isolate overflow-hidden">
        <div
            x-data="siteSlider"
            data-slider
            data-mode="{{ $fade ? 'fade' : 'slide' }}"
            data-autoplay="{{ $autoplay ? 'true' : 'false' }}"
            data-interval="{{ $interval }}"
            role="region"
            aria-roledescription="{{ __('site.slider.name', [], $locale) }}"
            aria-label="{{ $slides[0]['title'] }}"
            x-on:mouseenter="hover(true)"
            x-on:mouseleave="hover(false)"
            x-on:focusin="focusIn()"
            x-on:focusout="focusOut($event)"
            x-on:keydown="key($event)"
            class="relative"
        >
            <div
                x-ref="track"
                id="{{ $trackId }}"
                aria-live="polite"
                x-bind:aria-live="live"
                @unless ($fade) x-on:scroll.passive="scrolled()" @endunless
                @class([
                    'grid' => $fade,
                    'flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain [scrollbar-width:none] [&::-webkit-scrollbar]:hidden' => ! $fade,
                ])
            >
                @foreach ($slides as $slide)
                    @php
                        $position = $loop->index;
                        $heading = $loop->first ? 'h1' : 'h2';
                    @endphp
                    <div
                        data-slide
                        role="group"
                        aria-roledescription="{{ __('site.slider.slide', [], $locale) }}"
                        aria-label="{{ __('site.slider.position', ['number' => $loop->iteration, 'total' => $total], $locale) }}"
                        @if ($fade)
                            x-bind:class="{ 'invisible opacity-0': ! isCurrent({{ $position }}) }"
                            @unless ($loop->first) aria-hidden="true" inert @endunless
                        @endif
                        x-bind:aria-hidden="isCurrent({{ $position }}) ? null : 'true'"
                        x-bind:inert="! isCurrent({{ $position }})"
                        @class([
                            'relative isolate flex min-h-[32rem] items-center sm:min-h-[40rem]',
                            'col-start-1 row-start-1 transition-[opacity,visibility] duration-700 ease-out motion-reduce:transition-none' => $fade,
                            'invisible opacity-0' => $fade && ! $loop->first,
                            'w-full shrink-0 snap-start snap-always' => ! $fade,
                        ])
                    >
                        @if ($slide['image'] !== null)
                            <x-sites.image
                                :uuid="$slide['image']"
                                :alt="$slide['alt']"
                                sizes="100vw"
                                :loading="$loop->first ? 'eager' : 'lazy'"
                                :fetchpriority="$loop->first ? 'high' : null"
                                class="absolute inset-0 -z-20 size-full object-cover"
                            />
                        @endif
                        <div aria-hidden="true" @class(['absolute inset-0 -z-10', 'bg-ink/65' => $slide['image'] !== null, 'bg-ink' => $slide['image'] === null])></div>

                        <div @class(['mx-auto flex w-full max-w-3xl flex-col items-center gap-5 px-6 pt-20 text-center text-page sm:pt-24', 'pb-32' => $total > 1, 'pb-20 sm:pb-24' => $total === 1])>
                            @if ($slide['eyebrow'] !== '')
                                <p class="text-sm font-semibold tracking-wide" dir="auto">{{ $slide['eyebrow'] }}</p>
                            @endif

                            <{{ $heading }} class="font-heading text-4xl leading-tight font-bold text-balance sm:text-6xl" dir="auto">{{ $slide['title'] }}</{{ $heading }}>

                            @if ($slide['subtitle'] !== '')
                                <p class="max-w-2xl text-lg leading-relaxed text-pretty sm:text-xl" dir="auto">{{ $slide['subtitle'] }}</p>
                            @endif

                            @if ($slide['button_url'] !== null)
                                <x-sites.link :href="$slide['button_url']" class="site-button mt-3 inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-page motion-reduce:transition-none">
                                    <span dir="auto">{{ $slide['button_label'] }}</span>
                                    <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                                </x-sites.link>
                            @endif

                            @if ($slide['image'] === null && $site->preview)
                                <x-sites.image :preview="true" class="mt-2 w-full max-w-xs" />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($total > 1)
                <div hidden x-bind:hidden="false" class="absolute inset-x-0 bottom-6 z-10 flex items-center justify-center gap-3 px-6">
                    <button type="button" x-on:click="previous()" aria-controls="{{ $trackId }}" class="{{ $control }}">
                        <span class="sr-only">{{ __('site.slider.previous', [], $locale) }}</span>
                        <svg class="size-5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    </button>

                    <div class="flex items-center gap-1">
                        @foreach ($slides as $slide)
                            <button
                                type="button"
                                data-slide-dot
                                x-on:click="go({{ $loop->index }})"
                                aria-controls="{{ $trackId }}"
                                aria-label="{{ __('site.slider.show', ['number' => $loop->iteration], $locale) }}"
                                @if ($loop->first) aria-current="true" @endif
                                x-bind:aria-current="isCurrent({{ $loop->index }}) ? 'true' : null"
                                class="group flex size-6 items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-page"
                            >
                                <span aria-hidden="true" class="block h-2.5 w-2.5 rounded-full bg-page opacity-60 transition-all group-hover:opacity-100 group-aria-[current=true]:w-6 group-aria-[current=true]:opacity-100 motion-reduce:transition-none"></span>
                            </button>
                        @endforeach
                    </div>

                    <button type="button" x-on:click="next()" aria-controls="{{ $trackId }}" class="{{ $control }}">
                        <span class="sr-only">{{ __('site.slider.next', [], $locale) }}</span>
                        <svg class="size-5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>

                    @if ($autoplay)
                        <button type="button" data-slider-toggle hidden x-bind:hidden="! autoplay" x-on:click="toggle()" class="{{ $control }}">
                            <span class="sr-only" x-text="playing ? @js(__('site.slider.pause', [], $locale)) : @js(__('site.slider.play', [], $locale))">{{ __('site.slider.pause', [], $locale) }}</span>
                            <svg x-show="playing" class="size-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" /></svg>
                            <svg x-show="! playing" x-cloak class="size-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a.5.5 0 0 0 .77.42l10-6.5a.5.5 0 0 0 0-.84l-10-6.5A.5.5 0 0 0 8 5.5Z" /></svg>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </x-sites.section>
@elseif ($site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16">
        <p class="mx-auto max-w-3xl rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_items', [], $locale) }}</p>
    </x-sites.section>
@endif
