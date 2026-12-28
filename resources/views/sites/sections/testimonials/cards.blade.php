{{--
    Shared · Testimonials, cards (P1-35), for every theme without its own. Styled with the theme tokens only.
    Each testimonial is a <figure> with its <blockquote> and a <figcaption> naming who said it
    (<x-sites.testimonial>). Without any, the section is left out except in the preview.
--}}
@if ($testimonials !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" align="center" />

            @if ($testimonials === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.testimonials.empty', [], $site->locale->value) }}</p>
            @else
                <ul role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        <li>
                            <x-sites.testimonial :testimonial="$testimonial" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-sites.section>
@endif
