{{-- Why a website is suspended, in the words staff wrote for its owner, and how to write back (Q6). $suspendedWebsite: Website. --}}
@if (filled($suspendedWebsite->suspended_message))
    <p dir="auto" class="whitespace-pre-line" data-suspension-reason>{{ __('websites.suspended_banner.reason', ['reason' => $suspendedWebsite->suspended_message]) }}</p>
@endif
@if (filled(config('platform.support_email')))
    <p>{{ __('websites.suspended_banner.contact', ['email' => config('platform.support_email')]) }}</p>
@endif
