<x-layouts::app :title="__('settings.security.title')" :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('settings.security.title')]]">
    @include('partials.settings-nav')

    <x-ui.card :title="__('settings.security.two_factor')" :description="__('settings.security.two_factor_intro')">
        <x-slot:actions>
            <x-ui.badge :color="$isOn ? 'green' : 'stone'">{{ $isOn ? __('settings.security.on') : __('settings.security.off') }}</x-ui.badge>
        </x-slot:actions>

        @if ($isSettingUp)
            <div class="flex flex-col gap-5">
                <p class="text-sm text-stone-700">{{ __('settings.security.setup_intro') }}</p>

                <div class="w-fit rounded-lg border border-stone-200 bg-white p-3" aria-hidden="true">{!! $qrCode !!}</div>

                <p class="text-sm text-stone-600">
                    {{ __('settings.security.setup_key') }}
                    <code dir="ltr" class="rounded bg-stone-100 px-1.5 py-0.5 font-mono text-stone-900 select-all">{{ $setupKey }}</code>
                </p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-col gap-4 sm:max-w-xs">
                    @csrf
                    <x-ui.input name="code" bag="confirmTwoFactorAuthentication" :label="__('auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" dir="ltr" required autofocus />
                    <x-ui.button type="submit">{{ __('settings.security.confirm') }}</x-ui.button>
                </form>
            </div>
        @elseif ($isOn)
            <div class="flex flex-col gap-4">
                <p class="text-sm text-stone-700">{{ __('settings.security.is_on') }}</p>

                @if ($recoveryCodes !== [])
                    <div class="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm text-amber-900">{{ __('settings.security.recovery_intro') }}</p>
                        <ul dir="ltr" class="grid gap-1 font-mono text-sm text-stone-900 sm:grid-cols-2">
                            @foreach ($recoveryCodes as $code)
                                <li class="select-all">{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @else
            <p class="text-sm text-stone-700">{{ __('settings.security.is_off') }}</p>
            @if ($user->is_staff)
                <p class="mt-2 text-sm font-medium text-amber-800">{{ __('settings.security.staff_required') }}</p>
            @endif
        @endif

        <x-slot:footer>
            @if ($isSettingUp || $isOn)
                @if ($isOn)
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary">{{ __('settings.security.regenerate') }}</x-ui.button>
                    </form>
                @endif

                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" :variant="$isOn ? 'danger' : 'ghost'">{{ $isOn ? __('settings.security.disable') : __('settings.security.cancel') }}</x-ui.button>
                </form>
            @else
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <x-ui.button type="submit">{{ __('settings.security.enable') }}</x-ui.button>
                </form>
            @endif
        </x-slot:footer>
    </x-ui.card>
</x-layouts::app>
