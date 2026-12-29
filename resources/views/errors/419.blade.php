{{-- HTTP 419: the form's CSRF token expired (the session ended, or the page stayed open too long). --}}
<x-layouts::error code="419" :title="__('errors.419.title')" :message="__('errors.419.message')">
    <x-ui.button :href="url()->previous(url('/'))">{{ __('errors.419.action') }}</x-ui.button>
    <x-ui.button :href="url('/')" variant="secondary">{{ __('errors.home') }}</x-ui.button>
</x-layouts::error>
