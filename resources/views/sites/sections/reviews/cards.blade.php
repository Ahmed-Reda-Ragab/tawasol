{{--
    Shared · Client reviews, cards, for every theme without its own. Styled with the theme tokens only.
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
                <ul role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($reviews as $review)
                        <li><x-sites.review :review="$review" :locale="$locale" /></li>
                    @endforeach
                </ul>

                <p class="text-center text-sm text-muted">{{ __('site.reviews.note', [], $locale) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
