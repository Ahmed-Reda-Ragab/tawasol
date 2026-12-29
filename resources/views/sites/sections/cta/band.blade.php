{{--
    Shared · Call to action, band: a full-width strip in the primary colour with the text and
    button, and the optional image on the end side. Styled with the theme tokens only.
    Without an image the owner's preview shows where to upload one; a public page shows the text alone.
    With no title, text or button, the section is left out except in the preview.
--}}
@php
    $uuid = $content['image'] ?? null;
    $hasImage = is_string($uuid) && $uuid !== '' && app(\App\Modules\Sites\Services\ImageSet::class)->find($uuid) !== null;
    $hasMedia = $hasImage || $site->preview;
    $hasButton = filled($content['button_label'] ?? null) && filled($content['button_url'] ?? null);
    $hasText = filled($content['title'] ?? null) || filled($content['text'] ?? null) || $hasButton;
@endphp

@if ($hasText || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="bg-primary px-6 py-14 text-on-primary sm:py-20">
        <div class="@container mx-auto max-w-6xl">
            <div @class(['grid items-center gap-10', '@3xl:grid-cols-[3fr_2fr] @3xl:gap-14' => $hasMedia])>
                <div class="flex flex-col items-start gap-5">
                    @if (filled($content['title'] ?? null))
                        <h2 class="font-heading text-3xl font-bold text-balance sm:text-4xl" dir="auto">{{ $content['title'] }}</h2>
                    @endif
                    @if (filled($content['text'] ?? null))
                        <p class="max-w-2xl text-lg leading-relaxed whitespace-pre-line text-on-primary" dir="auto">{{ $content['text'] }}</p>
                    @endif
                    @if ($hasButton)
                        <x-sites.link :href="$content['button_url']" class="site-button-on-primary mt-2 inline-flex items-center gap-2 rounded-site bg-on-primary px-7 py-3 text-sm font-semibold text-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-on-primary">
                            <span dir="auto">{{ $content['button_label'] }}</span>
                            <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </x-sites.link>
                    @endif
                </div>

                @if ($hasMedia)
                    <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 1152px) 27rem, (min-width: 768px) 40vw, 100vw" :preview="$site->preview" class="aspect-[4/3] w-full rounded-site object-cover" />
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
