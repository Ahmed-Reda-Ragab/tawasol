{{--
    Shared · Client reviews, carousel, for every theme without its own. Styled with the theme tokens only.
    Each review (<x-sites.review>) was written by the client. Without any, the section is left out
    except in the preview.
--}}
@php($locale = $site->locale->value)

@if ($reviews !== [] || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-6xl flex-col gap-10">
            <x-sites.heading :title="$content['title'] ?? null" :intro="$content['intro'] ?? null" align="center" />

            @if ($reviews === [])
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.reviews.empty', [], $locale) }}</p>
            @else
                <x-sites.carousel :label="$content['title'] ?? null" :locale="$locale">
                    @foreach ($reviews as $review)
                        <li class="w-[85%] shrink-0 snap-start sm:w-[45%] lg:w-[31%]"><x-sites.review :review="$review" :locale="$locale" /></li>
                    @endforeach
                </x-sites.carousel>

                <p class="text-center text-sm text-muted">{{ __('site.reviews.note', [], $locale) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
