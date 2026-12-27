{{--
    The first validation error for a field, if any.
    <x-ui.error for="profile[name]" />   (HTML or dot-notation name)
--}}
@props([
    'for',
    'id' => null,
])

@php
    $field = new \App\Support\Forms\FieldName($for);
    $message = ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($field->key());
@endphp

@if ($message)
    <p id="{{ $id ?? $field->id().'-error' }}" {{ $attributes->class('text-sm text-red-600') }}>{{ $message }}</p>
@endif
