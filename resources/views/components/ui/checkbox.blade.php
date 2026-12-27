{{--
    Checkbox with its label on the inline-end side.
    <x-ui.checkbox name="remember" :label="__('auth.login.remember')" />

    Checked when old() holds a truthy value after a failed submit, otherwise when $checked is true.
--}}
@props([
    'name',
    'label',
    'value' => '1',
    'checked' => false,
    'hint' => null,
    'id' => null,
])

@php
    $field = new \App\Support\Forms\FieldName($name);
    $id ??= $field->id();
    $isChecked = (bool) old($field->key(), $checked);
@endphp

<div class="flex items-start gap-3">
    <input
        type="checkbox"
        name="{{ $name }}"
        id="{{ $id }}"
        value="{{ $value }}"
        @checked($isChecked)
        @if ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->class('mt-0.5 size-4 shrink-0 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600') }}
    >
    <div class="flex flex-col gap-0.5">
        <label for="{{ $id }}" class="text-sm text-stone-800">{{ $label }}</label>
        @if ($hint)
            <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
        @endif
    </div>
</div>
