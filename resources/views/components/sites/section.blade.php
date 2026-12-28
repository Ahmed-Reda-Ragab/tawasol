{{--
    The wrapper of every website section (plan §5.6, P1-29). It prints the section's
    anchor, which the menu and the tabs link to, its tone, and its id for the editor's preview.
    A tone re-maps the theme's colour variables on this element (resources/css/sites/_section.css),
    so the view inside needs no per-tone classes. The theme's --site-anchor-offset becomes
    the scroll margin, so anchors clear a sticky header.

    <x-sites.section :anchor="$anchor" :tone="$tone" :section-id="$sectionId" class="px-6 py-16">…</x-sites.section>

    as: the element, section (default) or footer.
--}}
@props([
    'anchor',
    'tone' => 'default',
    'sectionId' => null,
    'as' => 'section',
])

@php
    $element = $as === 'footer' ? 'footer' : 'section';
@endphp

<{{ $element }} {{ $attributes->merge([
    'id' => $anchor,
    'data-tone' => \App\Modules\Sites\Enums\SectionTone::fromSetting($tone)->value,
    'data-section-id' => filled($sectionId) ? $sectionId : null,
]) }}>
    {{ $slot }}
</{{ $element }}>
