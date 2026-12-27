{{-- Too many requests: shown when an auth form's rate limit is reached (FortifyServiceProvider). --}}
<x-layouts::guest :title="__('errors.429.title')">
    <div class="flex flex-col items-center gap-4 text-center">
        <div class="rounded-full bg-amber-50 p-3 text-amber-700">
            <x-ui.icon name="warning" class="size-6" />
        </div>
        <p class="text-sm text-stone-600">{{ __('errors.429.message') }}</p>
        <x-ui.button :href="url()->previous(url('/'))" variant="secondary">{{ __('errors.back') }}</x-ui.button>
    </div>
</x-layouts::guest>
