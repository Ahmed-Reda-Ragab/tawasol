<x-layouts::guest :title="__('auth.register.title')">
    <p class="mb-5 text-sm text-stone-600">{{ __('auth.register.intro') }}</p>

    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-ui.input name="name" :label="__('validation.attributes.name')" required autofocus autocomplete="name" />
        <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" required autocomplete="email" />
        <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" :hint="__('auth.password_hint')" required autocomplete="new-password" />
        <x-ui.input name="password_confirmation" type="password" :label="__('validation.attributes.password_confirmation')" required autocomplete="new-password" />

        <x-ui.button type="submit" class="w-full">{{ __('auth.register.submit') }}</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800">{{ __('auth.register.login_link') }}</a>
    </p>
</x-layouts::guest>
