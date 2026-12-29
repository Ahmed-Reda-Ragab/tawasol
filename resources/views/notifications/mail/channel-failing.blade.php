{{-- The channel.failing email (ChannelFailingMail). Details go through <x-mail::details>, which escapes them and keeps them out of Markdown. --}}
<x-mail::message>
# {{ $heading }}

{{ $intro }}

<x-mail::details :rows="$details" />

<x-mail::button :url="$logUrl">
{{ $action }}
</x-mail::button>

{{ $reason }}

{{ __('mail.salutation') }}<br>
{{ config('app.name') }}

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $logUrl }}]({{ $logUrl }})</span>
</x-slot:subcopy>
</x-mail::message>
