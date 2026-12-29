{{--
    File picker with label, hint and validation error.
    <x-ui.file name="photo" :label="__('profile.photo_upload')" accept="image/jpeg,image/png,image/webp" />

    bag="…" reads the error from a named error bag (a page with several upload forms).

    The surrounding <form> needs enctype="multipart/form-data".
--}}
@props([
    'name',
    'label' => null,
    'hint' => null,
    'id' => null,
    'bag' => 'default',
])

@php
    $field = new \App\Support\Forms\FieldName($name);
    $id ??= $field->id();
    $error = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->first($field->key());
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null]));
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <x-ui.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-ui.label>
    @endif

    <input
        type="file"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'block w-full text-sm text-stone-600',
            'file:me-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-stone-800 hover:file:bg-stone-200',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        ]) }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-stone-500">{{ $hint }}</p>
    @endif

    <x-ui.error :for="$name" :id="$id.'-error'" :bag="$bag" />
</div>
