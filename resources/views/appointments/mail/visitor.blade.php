{{-- The email to a visitor about their appointment (AppointmentVisitorMail). Every line is plain text, escaped here, never Markdown. --}}
<x-mail::message>
# {{ $heading }}

@foreach ($paragraphs as $paragraph)
{{ $paragraph }}

@endforeach
{{ $signature }}
</x-mail::message>
