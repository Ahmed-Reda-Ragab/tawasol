{{--
    Text-like input with label, hint and validation error, wired for screen readers.
    <x-ui.input name="email" type="email" :label="__('validation.attributes.email')" required autocomplete="email" />

    - Repopulates old() after a failed submit (never for passwords).
    - email, url and tel fields are left-to-right even on Arabic pages.
    - Inside <x-form.locale-panel> the field takes the panel's language and direction.
    - Extra attributes (required, placeholder, dir, x-model…) go to the <input>.
    - bag="…" reads the error from a named error bag (Fortify uses some).
--}}
@aware([
    'locale' => null,
])

@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'id' => null,
    'bag' => 'default',
])

@php
    $field = new \App\Support\Forms\FieldName($name);
    $id ??= $field->id();
    $error = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->first($field->key());
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null]));
    $currentValue = $type === 'password' ? null : old($field->key(), $value);
    $contentLocale = $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::tryFrom((string) $locale);
    $direction = in_array($type, ['email', 'url', 'tel'], true) ? 'ltr' : $contentLocale?->direction();
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <x-ui.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-ui.label>
    @endif

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($currentValue !== null) value="{{ $currentValue }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(array_filter(['dir' => $direction, 'lang' => $contentLocale?->value]))->class([
            'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:outline-2 disabled:cursor-not-allowed disabled:bg-stone-50 disabled:text-stone-500',
            'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25' => ! $error,
            'border-red-400 focus:border-red-500 focus:outline-red-500/25' => $error,
        ]) }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
    @endif

    <x-ui.error :for="$name" :id="$id.'-error'" :bag="$bag" />
</div>
