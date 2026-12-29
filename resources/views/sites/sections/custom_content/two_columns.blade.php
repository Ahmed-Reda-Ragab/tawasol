{{--
    Shared · Custom content, two columns (P2-05), for every theme without its own. Styled with the theme tokens only.
    The owner's formatted text (purified again by CustomContentSection::viewData and by
    <x-sites.rich-text>) beside the image; the preview shows where to upload a missing one.
    Without an image on a public page, the title takes the first column and the text the
    second. With nothing to show, the section is left out except in the preview.
--}}
@php
    $withImage = $hasImage || $site->preview;
    $titleBeside = ! $withImage && filled($content['title'] ?? null);
@endphp

@if (! $isEmpty || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div @class([
            'mx-auto grid gap-10 lg:gap-16',
            'max-w-6xl items-center lg:grid-cols-2' => $withImage,
            'max-w-6xl lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]' => $titleBeside,
            'max-w-3xl' => ! $withImage && ! $titleBeside,
        ])>
            <div @class(['flex min-w-0 flex-col gap-8', 'contents' => $titleBeside])>
                <x-sites.heading :title="$content['title'] ?? null" />

                @if ($body !== '')
                    <x-sites.rich-text :html="$body" dir="auto" class="min-w-0 text-lg text-ink" />
                @elseif ($site->preview)
                    <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_content', [], $site->locale->value) }}</p>
                @endif
            </div>

            @if ($withImage)
                <x-sites.image :uuid="$content['image'] ?? null" :alt="$content['image_alt'] ?? ''" :preview="$site->preview" sizes="(min-width: 1024px) 560px, 100vw" class="aspect-[4/3] w-full rounded-site object-cover" />
            @endif
        </div>
    </x-sites.section>
@endif
