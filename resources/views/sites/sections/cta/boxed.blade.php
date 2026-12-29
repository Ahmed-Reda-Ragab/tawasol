{{--
    Shared · Call to action, boxed: a rounded card with the text and button, and the optional
    image on the end side. Styled with the theme tokens only.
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
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16 sm:py-24">
        <div class="@container mx-auto max-w-5xl overflow-hidden rounded-site border border-line bg-surface">
            <div @class(['grid items-center', '@3xl:grid-cols-2' => $hasMedia])>
                <div @class(['flex flex-col gap-5 p-8 @3xl:p-12', 'items-start' => $hasMedia, 'items-center text-center' => ! $hasMedia])>
                    @if (filled($content['title'] ?? null))
                        <h2 class="font-heading text-3xl font-bold text-balance" dir="auto">{{ $content['title'] }}</h2>
                    @endif
                    @if (filled($content['text'] ?? null))
                        <p class="max-w-xl text-lg leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $content['text'] }}</p>
                    @endif
                    @if ($hasButton)
                        <x-sites.link :href="$content['button_url']" class="site-button mt-2 inline-flex items-center gap-2 rounded-site bg-primary px-7 py-3 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            <span dir="auto">{{ $content['button_label'] }}</span>
                            <svg class="size-4 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </x-sites.link>
                    @endif
                </div>

                @if ($hasMedia)
                    <x-sites.image :uuid="$uuid" :alt="$content['image_alt'] ?? ''" sizes="(min-width: 1024px) 32rem, 100vw" :preview="$site->preview" class="aspect-[4/3] size-full object-cover @3xl:aspect-auto @3xl:min-h-80" />
                @endif
            </div>
        </div>
    </x-sites.section>
@endif
