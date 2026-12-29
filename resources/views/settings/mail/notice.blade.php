{{-- An account email (the workspace export, deleting the workspace): a heading, short paragraphs and an optional button. --}}
<x-mail::message>
# {{ $heading }}

@foreach ($paragraphs as $paragraph)
{{ $paragraph }}

@endforeach
@if ($actionUrl !== null)
<x-mail::button :url="$actionUrl">
{{ $action }}
</x-mail::button>

@endif
{{ __('mail.salutation') }}<br>
{{ config('app.name') }}
@if ($actionUrl !== null)

<x-slot:subcopy>
{{ __('mail.button_fallback', ['action' => $action]) }} <span class="break-all">[{{ $actionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endif
</x-mail::message>
