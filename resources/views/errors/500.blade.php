{{-- HTTP 500: an unexpected error. Never shows the exception; the log has it. --}}
<x-layouts::error code="500" :title="__('errors.500.title')" :message="__('errors.500.message')">
    <x-ui.button :href="url('/')">{{ __('errors.home') }}</x-ui.button>
    <x-ui.button :href="route('help.index')" variant="secondary">{{ __('errors.help') }}</x-ui.button>
</x-layouts::error>
