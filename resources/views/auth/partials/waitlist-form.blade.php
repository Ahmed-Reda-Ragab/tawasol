{{--
    The beta waitlist form (P2-16), on the sign-up page in waitlist mode: name, email and
    profession, plus a honeypot no person fills. Posts to waitlist.store, which thanks
    everyone the same way.
--}}
@php($honeypot = \App\Modules\Platform\Http\Requests\JoinWaitlistRequest::HONEYPOT)

<p class="mb-5 text-sm text-stone-600">{{ __('beta.waitlist.intro') }}</p>

<form method="POST" action="{{ route('waitlist.store') }}" class="relative flex flex-col gap-5">
    @csrf
    @if (filled($colleagueCode ?? null))
        <input type="hidden" name="colleague" value="{{ $colleagueCode }}">
    @endif

    <x-ui.input name="name" :label="__('validation.attributes.name')" required autofocus autocomplete="name" maxlength="120" />
    <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" required autocomplete="email" maxlength="255" />
    <x-ui.input name="profession" :label="__('beta.waitlist.profession')" :hint="__('beta.waitlist.profession_hint')" required autocomplete="organization-title" maxlength="120" />

    <div aria-hidden="true" class="absolute -start-[9999px] size-px overflow-hidden">
        <label for="{{ $honeypot }}">{{ __('beta.waitlist.leave_empty') }}</label>
        <input type="text" name="{{ $honeypot }}" id="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
    </div>

    <x-ui.button type="submit" class="w-full">{{ __('beta.waitlist.submit') }}</x-ui.button>

    <p class="text-xs leading-relaxed text-stone-500">{{ __('beta.waitlist.privacy') }}</p>
</form>
