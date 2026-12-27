<x-layouts::guest :title="__('auth.confirm_password.title')">
    <p class="mb-5 text-sm text-stone-600">{{ __('auth.confirm_password.intro') }}</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" required autofocus autocomplete="current-password" />

        <x-ui.button type="submit" class="w-full">{{ __('auth.confirm_password.submit') }}</x-ui.button>
    </form>
</x-layouts::guest>
