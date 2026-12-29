{{-- HTTP 429: a rate limit was reached, such as an auth form's (FortifyServiceProvider). --}}
<x-layouts::error code="429" :title="__('errors.429.title')" :message="__('errors.429.message')">
    <x-ui.button :href="url()->previous(url('/'))" variant="secondary">{{ __('errors.back') }}</x-ui.button>
</x-layouts::error>
