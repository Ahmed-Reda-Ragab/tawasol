{{-- HTTP 503: maintenance mode (php artisan down, see docks-plan/ops/runbook.md) or a service that is down. --}}
<x-layouts::error code="503" :title="__('errors.503.title')" :message="__('errors.503.message')">
    <x-ui.button :href="url()->current()">{{ __('errors.retry') }}</x-ui.button>
</x-layouts::error>
