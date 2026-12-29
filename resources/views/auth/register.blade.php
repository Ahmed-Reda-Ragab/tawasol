{{--
    Sign-up. During the private beta (P2-16) $beta (Platform's SignUpPage, from the view composer
    in PlatformServiceProvider) decides what it shows: the account form, with an invite code field
    in invite and waitlist modes, or the waitlist form instead. A signed waitlist invite link fills
    in the code (read-only), the name and the email.
--}}
@php
    $beta ??= null;
    $waitlist = $beta?->waitlist ?? false;
@endphp

<x-layouts::guest :title="$waitlist ? __('beta.waitlist.title') : __('auth.register.title')">
    @if (filled($beta?->notice))
        <p role="alert" class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $beta->notice }}</p>
    @endif

    @if ($waitlist)
        @include('auth.partials.waitlist-form')
    @else
        <p class="mb-5 text-sm text-stone-600">{{ $beta?->asksForInvite ? __('beta.register.intro') : __('auth.register.intro') }}</p>

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            @if ($beta?->asksForInvite)
                <x-ui.input
                    name="invite_code"
                    :label="__('validation.attributes.invite_code')"
                    :value="$beta->inviteCode"
                    :hint="$beta->fromInviteLink ? null : __('beta.register.invite_hint')"
                    :readonly="$beta->fromInviteLink"
                    required
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    dir="ltr"
                    maxlength="64"
                />
            @endif

            <x-ui.input name="name" :label="__('validation.attributes.name')" :value="$beta?->name" required autofocus autocomplete="name" />
            <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" :value="$beta?->email" required autocomplete="email" />
            <x-ui.input name="password" type="password" :label="__('validation.attributes.password')" :hint="__('auth.password_hint')" required autocomplete="new-password" />
            <x-ui.input name="password_confirmation" type="password" :label="__('validation.attributes.password_confirmation')" required autocomplete="new-password" />

            <x-ui.button type="submit" class="w-full">{{ __('auth.register.submit') }}</x-ui.button>
        </form>
    @endif

    <p class="mt-6 text-center text-sm text-stone-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800">{{ __('auth.register.login_link') }}</a>
    </p>
</x-layouts::guest>
