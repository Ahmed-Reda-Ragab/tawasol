{{-- Plain-text version of <x-mail::details>: one "Label: value" line per row. --}}
@props(['rows' => []])
@foreach ($rows as $row)
{{ $row['label'] }}: {{ $row['value'] }}
@endforeach
