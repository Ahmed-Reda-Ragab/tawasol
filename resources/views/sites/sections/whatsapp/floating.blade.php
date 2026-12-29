{{--
    Shared · WhatsApp, floating (P1-44): a round button fixed at the bottom on the inline end (the
    left in RTL), on every screen of the page. It sits above the language switch when the page has
    one (resources/css/sites/_section.css). The section itself takes no room in the page.
    Without a number (in the section or the profile), visitors see nothing and the preview a note.
--}}
@php
    $language = $site->locale->value;
    $label = filled($content['button_label'] ?? null) ? $content['button_label'] : __('site.contact.whatsapp', [], $language);
@endphp

@if ($whatsapp !== null || $site->preview)
    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" @class(['px-6 py-6' => $whatsapp === null])>
        @if ($whatsapp !== null)
            <x-sites.whatsapp-link
                :href="$whatsapp"
                :section-id="$sectionId"
                :site="$site"
                data-whatsapp-float
                :title="$label"
                class="fixed end-4 bottom-4 z-40 inline-flex size-14 items-center justify-center gap-2 rounded-full bg-[#128C7E] text-white shadow-lg shadow-ink/25 transition hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#128C7E] motion-reduce:transition-none motion-reduce:hover:scale-100 sm:size-auto sm:px-5 sm:py-3.5"
            >
                <x-sites.whatsapp-icon class="size-7 sm:size-6" />
                <span class="sr-only font-semibold sm:not-sr-only sm:text-sm" dir="auto">{{ $label }}</span>
            </x-sites.whatsapp-link>
        @else
            <p class="mx-auto max-w-6xl rounded-site border border-dashed border-line p-4 text-sm text-muted">{{ __('site.preview.no_whatsapp', [], $language) }}</p>
        @endif
    </x-sites.section>
@endif
