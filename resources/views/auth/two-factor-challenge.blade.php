<x-layouts::guest :title="__('auth.two_factor.title')">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }" class="flex flex-col gap-5">
        <p x-show="! recovery" class="text-sm text-stone-600">{{ __('auth.two_factor.intro') }}</p>
        <p x-show="recovery" x-cloak class="text-sm text-stone-600">{{ __('auth.two_factor.recovery_intro') }}</p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
            @csrf

            <div x-show="! recovery">
                <x-ui.input name="code" :label="__('auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" dir="ltr" autofocus x-bind:disabled="recovery" />
            </div>

            <div x-show="recovery" x-cloak>
                <x-ui.input name="recovery_code" :label="__('auth.two_factor.recovery_code')" autocomplete="one-time-code" dir="ltr" x-bind:disabled="! recovery" />
            </div>

            <x-ui.button type="submit" class="w-full">{{ __('auth.two_factor.submit') }}</x-ui.button>
        </form>

        <button
            type="button"
            x-on:click="recovery = ! recovery"
            class="text-sm font-medium text-brand-700 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-brand-600"
        >
            <span x-show="! recovery">{{ __('auth.two_factor.use_recovery') }}</span>
            <span x-show="recovery" x-cloak>{{ __('auth.two_factor.use_code') }}</span>
        </button>
    </div>
</x-layouts::guest>
