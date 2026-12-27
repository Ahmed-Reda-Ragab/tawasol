{{-- Platform admin layout (staff only, P0-14). Same shell as the dashboard, dark sidebar and admin navigation. --}}
@props([
    'title' => null,
    'breadcrumbs' => [],
])

<x-layouts::shell :title="$title" :breadcrumbs="$breadcrumbs" sidebar="partials.admin.sidebar" variant="admin">
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>

    {{ $slot }}
</x-layouts::shell>
