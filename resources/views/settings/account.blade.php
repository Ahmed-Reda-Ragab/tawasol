<x-layouts::app :title="__('settings.account.title')" :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('settings.account.title')]]">
    @include('partials.settings-nav')

    <form method="POST" action="{{ route('user-profile-information.update') }}">
        @csrf
        @method('PUT')

        <x-ui.card :title="__('settings.account.profile')" :description="__('settings.account.profile_intro')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" :label="__('validation.attributes.name')" :value="$user->name" required autocomplete="name" />
                <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" :value="$user->email" :hint="__('settings.account.email_hint')" required autocomplete="email" />
                <x-ui.select name="locale" :label="__('settings.account.locale')" :options="$locales" :value="$user->locale ?? \App\Enums\Locale::current()->value" required />
                <x-ui.select name="timezone" :label="__('validation.attributes.timezone')" :options="$timezones" :value="$timezone" :hint="__('settings.account.timezone_hint')" required />
            </div>

            <x-slot:footer>
                <x-ui.button type="submit">{{ __('settings.account.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>

    <form method="POST" action="{{ route('user-password.update') }}">
        @csrf
        @method('PUT')

        <x-ui.card :title="__('settings.account.password')" :description="__('settings.account.password_intro')">
            <div class="grid gap-5 sm:max-w-md">
                <x-ui.input name="current_password" type="password" :label="__('validation.attributes.current_password')" required autocomplete="current-password" />
                <x-ui.input name="password" type="password" :label="__('settings.account.new_password')" :hint="__('auth.password_hint')" required autocomplete="new-password" />
                <x-ui.input name="password_confirmation" type="password" :label="__('validation.attributes.password_confirmation')" required autocomplete="new-password" />
            </div>

            <x-slot:footer>
                <x-ui.button type="submit">{{ __('settings.account.change_password') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>

    @if ($isOwner)
        @include('settings.partials.workspace-deletion')
    @endif
</x-layouts::app>
