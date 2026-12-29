{{--
    A link that opens WhatsApp to the owner (P1-44): the WhatsApp section's button, its floating
    button, and the header's WhatsApp action. It opens wa.me in a new tab; on a published page a
    click is also counted (resources/js/site/whatsapp.js sends section_id and the page language to
    sites.clicks.store with navigator.sendBeacon). The draft preview counts nothing.

    <x-sites.whatsapp-link :href="$whatsapp" :section-id="$sectionId" :site="$site" class="…">…</x-sites.whatsapp-link>

    Props: href (a https://wa.me/ link), section-id (the WhatsApp section), site (SiteContext).
--}}
@props([
    'href',
    'sectionId' => null,
    'site',
])

@php
    $clickUrl = null;

    if (! $site->preview && filled($sectionId) && \Illuminate\Support\Facades\Route::has('sites.clicks.store')) {
        try {
            $clickUrl = route('sites.clicks.store', [], false);
        } catch (\Illuminate\Routing\Exceptions\UrlGenerationException) {
            $clickUrl = null;
        }
    }
@endphp

<a
    href="{{ str_starts_with((string) $href, 'https://wa.me/') ? $href : '#' }}"
    target="_blank"
    rel="noopener noreferrer"
    @if ($clickUrl !== null) data-whatsapp-click="{{ $sectionId }}" data-click-url="{{ $clickUrl }}" @endif
    {{ $attributes }}
>{{ $slot }}<span class="sr-only"> {{ __('site.new_tab', [], $site->locale->value) }}</span></a>
