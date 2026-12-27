<x-layouts::guest :title="__('auth.login.title')">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" required autofocus autocomplete="username" />
        <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" required autocomplete="current-password" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.checkbox name="remember" :label="__('auth.login.remember')" />

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">{{ __('auth.login.forgot') }}</a>
            @endif
        </div>

        <x-ui.button type="submit" class="w-full">{{ __('auth.login.submit') }}</x-ui.button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-stone-600">
            {{ __('auth.login.no_account') }}
            <a href="{{ route('register') }}" class="font-medium text-brand-700 hover:text-brand-800">{{ __('auth.login.register_link') }}</a>
        </p>
    @endif
</x-layouts::guest>
