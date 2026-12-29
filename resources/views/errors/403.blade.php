{{-- HTTP 403 on the dashboard and marketing pages (P4-13). Public websites draw their own pages for these. --}}
<x-layouts::error code="403" :title="__('errors.403.title')" :message="__('errors.403.message')">
    <x-ui.button :href="url('/')">{{ __('errors.home') }}</x-ui.button>
    <x-ui.button :href="url()->previous(url('/'))" variant="secondary">{{ __('errors.back') }}</x-ui.button>
</x-layouts::error>
