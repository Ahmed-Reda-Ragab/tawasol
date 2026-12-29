{{--
    Owner dashboard layout.

    <x-layouts::app :title="__('nav.websites')" :breadcrumbs="[['label' => __('nav.websites')]]">
        <x-slot:actions><x-ui.button ...>...</x-ui.button></x-slot:actions>
        ...page...
    </x-layouts::app>

    wide: the page uses the full width beside the sidebar (the section editor's three panels).
    help: the slug of the help article about this page (P4-12); the top bar's Help link opens it,
    else the help center.
--}}
@props([
    'title' => null,
    'breadcrumbs' => [],
    'wide' => false,
    'help' => null,
])

<x-layouts::shell :title="$title" :breadcrumbs="$breadcrumbs" sidebar="partials.app.sidebar" variant="app" :wide="$wide" :help="$help">
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>

    {{ $slot }}
</x-layouts::shell>
