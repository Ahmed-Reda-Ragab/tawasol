{{-- Asks a client for a review (ReviewRequestMail). Every line is plain text, escaped here, never Markdown. --}}
<x-mail::message>
<div dir="{{ $direction }}">

{{ $greeting }}

{{ $ask }}

</div>

<x-mail::button :url="$url">
{{ $action }}
</x-mail::button>

<div dir="{{ $direction }}">

{{ $note }}

{{ $signature }}

</div>
</x-mail::message>
