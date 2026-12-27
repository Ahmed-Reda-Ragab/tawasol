<x-layouts::guest :title="__('auth.reset.title')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" :value="$request->query('email')" required autocomplete="username" />
        <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" :hint="__('auth.password_hint')" required autofocus autocomplete="new-password" />
        <x-ui.input name="password_confirmation" type="password" :label="__('validation.attributes.password_confirmation')" required autocomplete="new-password" />

        <x-ui.button type="submit" class="w-full">{{ __('auth.reset.submit') }}</x-ui.button>
    </form>
</x-layouts::guest>
