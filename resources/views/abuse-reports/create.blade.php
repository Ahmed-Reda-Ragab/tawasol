{{--
    "Report this site" (P1-21): reached from the footer link of every public website.
    $website (WebsiteOverview), $reasons (value => label), $honeypot (a field name no
    person fills), $sent (true right after this website was reported).
--}}
<x-layouts::guest :title="__('abuse.title')">
    @if ($sent)
        <div role="status" class="flex flex-col items-center gap-3 text-center">
            <x-ui.icon name="check-circle" class="size-10 text-emerald-600" />
            <p class="text-base font-semibold text-stone-900">{{ __('abuse.sent.title') }}</p>
            <p class="text-sm leading-relaxed text-stone-600">{{ __('abuse.sent.message') }}</p>
        </div>
    @else
        <form method="POST" action="{{ route('abuse-reports.store', ['site' => $website->slug]) }}" class="flex flex-col gap-5">
            @csrf

            <p class="text-sm leading-relaxed text-stone-600">
                {{ __('abuse.intro') }}
                <bdi dir="ltr" class="font-medium text-stone-900">{{ $website->host }}</bdi>
            </p>

            <x-ui.select name="reason" :label="__('abuse.form.reason')" :options="$reasons" :placeholder="__('abuse.form.choose')" required />
            <x-ui.textarea name="details" :label="__('abuse.form.details')" :hint="__('abuse.form.details_hint')" rows="4" dir="auto" maxlength="2000" />
            <x-ui.input name="reporter_email" type="email" :label="__('abuse.form.email')" :hint="__('abuse.form.email_hint')" autocomplete="email" dir="ltr" />

            <div aria-hidden="true" class="absolute -start-[9999px] size-px overflow-hidden">
                <label for="{{ $honeypot }}">{{ __('abuse.form.leave_empty') }}</label>
                <input type="text" name="{{ $honeypot }}" id="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
            </div>

            <x-ui.button type="submit" class="w-full">{{ __('abuse.form.submit') }}</x-ui.button>

            <p class="text-xs leading-relaxed text-stone-500">{{ __('abuse.form.privacy') }}</p>
        </form>
    @endif
</x-layouts::guest>
