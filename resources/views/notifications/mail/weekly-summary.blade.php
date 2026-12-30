{{-- The weekly summary email (WeeklySummaryMail). The workspace name only goes through <x-mail::details>, which escapes it. --}}
<x-mail::message>
# {{ $heading }}

<x-mail::details :rows="$details" />

{{ $tip }}

<x-mail::button :url="$dashboardUrl">
{{ $action }}
</x-mail::button>

{{ $reason }}

{{ __('mail.salutation') }}<br>
{{ config('app.name') }}

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $dashboardUrl }}]({{ $dashboardUrl }})</span>
</x-slot:subcopy>
</x-mail::message>
