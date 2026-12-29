{{-- The appointment-request email (AppointmentRequestedMail). Visitor text only goes through <x-mail::details>, which escapes it and keeps it out of Markdown. --}}
<x-mail::message>
# {{ $heading }}

{{ $intro }}

<x-mail::details :rows="$summary" />

@if ($contact !== [])
## {{ $contactTitle }}

<x-mail::details :rows="$contact" />

@endif
@if ($answers !== [])
## {{ $answersTitle }}

<x-mail::details :rows="$answers" />

@endif
@if ($private !== null)
{{ $private }}

@endif
<x-mail::button :url="$appointmentUrl">
{{ $action }}
</x-mail::button>

{{ $reason }}

{{ __('mail.salutation') }}<br>
{{ config('app.name') }}

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $appointmentUrl }}]({{ $appointmentUrl }})</span>
</x-slot:subcopy>
</x-mail::message>
