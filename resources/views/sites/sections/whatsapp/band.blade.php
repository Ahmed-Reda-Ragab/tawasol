{{--
    Shared · WhatsApp, band (P1-44): a full-width strip with a title, a line and the button that
    opens WhatsApp to the owner with the pre-filled message. Styled with the theme tokens only.
    Without a number (in the section or the profile), visitors see nothing and the preview a note.
--}}
@php
    $language = $site->locale->value;
    $label = filled($content['button_label'] ?? null) ? $content['button_label'] : __('site.contact.whatsapp', [], $language);
@endphp

@if ($whatsapp !== null || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-14 sm:py-16">
        <div class="mx-auto flex max-w-6xl flex-col items-start gap-6 rounded-site border border-line bg-surface p-8 sm:flex-row sm:items-center sm:justify-between sm:p-10">
            <div class="flex max-w-2xl flex-col gap-3">
                @if (filled($content['title'] ?? null))
                    <h2 class="font-heading text-2xl font-bold text-balance sm:text-3xl" dir="auto">{{ $content['title'] }}</h2>
                @endif
                @if (filled($content['text'] ?? null))
                    <p class="text-lg leading-relaxed whitespace-pre-line text-muted" dir="auto">{{ $content['text'] }}</p>
                @endif
            </div>

            @if ($whatsapp !== null)
                <x-sites.whatsapp-link :href="$whatsapp" :section-id="$sectionId" :site="$site" class="site-button inline-flex shrink-0 items-center gap-3 rounded-site bg-primary px-7 py-3.5 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    <x-sites.whatsapp-icon class="size-5" />
                    <span dir="auto">{{ $label }}</span>
                </x-sites.whatsapp-link>
            @else
                <p class="rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_whatsapp', [], $language) }}</p>
            @endif
        </div>
    </x-sites.section>
@endif
