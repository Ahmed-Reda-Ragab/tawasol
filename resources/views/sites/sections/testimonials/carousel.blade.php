{{--
    Shared · Testimonials, carousel (P1-35), for every theme without its own. Styled with the theme tokens only.
    The testimonials (<x-sites.testimonial>) in a scroll-snap strip with previous and next buttons
    (<x-sites.carousel>); without JS it is a plain scrollable strip. Without any testimonial, the
    section is left out except in the preview.
--}}
@php
    $locale = $site->locale->value;
@endphp

@if ($testimonials !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" align="center" />

            @if ($testimonials === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.testimonials.empty', [], $locale) }}</p>
            @else
                <x-sites.carousel :label="$content['title'] ?? null" :locale="$locale">
                    @foreach ($testimonials as $testimonial)
                        <li class="w-[85%] shrink-0 snap-start sm:w-[45%] lg:w-[31%]">
                            <x-sites.testimonial :testimonial="$testimonial" />
                        </li>
                    @endforeach
                </x-sites.carousel>
            @endif
        </div>
    </x-sites.section>
@endif
