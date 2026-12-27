<x-layouts::guest :title="__('auth.forgot.title')">
    <p class="mb-5 text-sm text-stone-600">{{ __('auth.forgot.intro') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" required autofocus autocomplete="email" />

        <x-ui.button type="submit" class="w-full">{{ __('auth.forgot.submit') }}</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800">{{ __('auth.forgot.back') }}</a>
    </p>
</x-layouts::guest>
