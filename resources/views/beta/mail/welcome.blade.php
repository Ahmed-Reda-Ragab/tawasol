{{-- The welcome email of a new beta account (BetaWelcomeMail). --}}
<x-mail::message>
# {{ $heading }}

{{ $intro }}

{{ $plan }}

## {{ $stepsTitle }}

@foreach ($steps as $step)
{{ $loop->iteration }}. {{ $step }}
@endforeach

{{ $feedback }}

<x-mail::button :url="$dashboardUrl">
{{ $action }}
</x-mail::button>

{{ __('mail.salutation') }}<br>
{{ config('app.name') }}

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $dashboardUrl }}]({{ $dashboardUrl }})</span>
</x-slot:subcopy>
</x-mail::message>
