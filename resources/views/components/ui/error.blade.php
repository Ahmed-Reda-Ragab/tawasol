{{--
    The first validation error for a field, if any.
    <x-ui.error for="profile[name]" />   (HTML or dot-notation name)
    <x-ui.error for="code" bag="confirmTwoFactorAuthentication" />   (a named error bag)
--}}
@props([
    'for',
    'id' => null,
    'bag' => 'default',
])

@php
    $field = new \App\Support\Forms\FieldName($for);
    $message = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->first($field->key());
@endphp

@if ($message)
    <p id="{{ $id ?? $field->id().'-error' }}" {{ $attributes->class('text-sm text-red-600') }}>{{ $message }}</p>
@endif
