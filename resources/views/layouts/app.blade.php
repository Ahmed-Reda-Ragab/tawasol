{{--
    Owner dashboard layout.

    <x-layouts::app :title="__('nav.websites')" :breadcrumbs="[['label' => __('nav.websites')]]">
        <x-slot:actions><x-ui.button ...>...</x-ui.button></x-slot:actions>
        ...page...
    </x-layouts::app>
--}}
@props([
    'title' => null,
    'breadcrumbs' => [],
])

<x-layouts::shell :title="$title" :breadcrumbs="$breadcrumbs" sidebar="partials.app.sidebar" variant="app">
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>

    {{ $slot }}
</x-layouts::shell>
