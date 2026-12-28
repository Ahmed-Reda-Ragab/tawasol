{{--
    Owner dashboard layout.

    <x-layouts::app :title="__('nav.websites')" :breadcrumbs="[['label' => __('nav.websites')]]">
        <x-slot:actions><x-ui.button ...>...</x-ui.button></x-slot:actions>
        ...page...
    </x-layouts::app>

    wide: the page uses the full width beside the sidebar (the section editor's three panels).
--}}
@props([
    'title' => null,
    'breadcrumbs' => [],
    'wide' => false,
])

<x-layouts::shell :title="$title" :breadcrumbs="$breadcrumbs" sidebar="partials.app.sidebar" variant="app" :wide="$wide">
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>

    {{ $slot }}
</x-layouts::shell>
