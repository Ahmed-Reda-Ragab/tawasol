{{--
    Shared · Custom content, prose (P2-05), for every theme without its own. Styled with the theme tokens only.
    One readable column: the title, the image when there is one, then the owner's formatted text,
    purified again by CustomContentSection::viewData and by <x-sites.rich-text>. With nothing to
    show, the section is left out except in the preview.
--}}
@if (! $isEmpty || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="mx-auto flex max-w-3xl flex-col gap-8">
            <x-sites.heading :title="$content['title'] ?? null" />

            @if ($hasImage)
                <x-sites.image :uuid="$content['image'] ?? null" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 800px) 768px, 100vw" class="aspect-[16/9] w-full rounded-site object-cover" />
            @endif

            @if ($body !== '')
                <x-sites.rich-text :html="$body" dir="auto" class="text-lg text-ink" />
            @elseif ($site->preview)
                <p class="rounded-site border border-dashed border-line p-4 text-muted">{{ __('site.preview.no_content', [], $site->locale->value) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
