{{-- The beta invitation a waitlist approval sends (BetaInvitationMail). No text from the person is printed. --}}
<x-mail::message>
# {{ $heading }}

{{ $intro }}

{{ $expires }}

<x-mail::button :url="$link">
{{ $action }}
</x-mail::button>

{{ $ignore }}

{{ __('mail.salutation') }}<br>
{{ config('app.name') }}

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $link }}]({{ $link }})</span>
</x-slot:subcopy>
</x-mail::message>
