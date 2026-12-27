{{--
    Native select with label, hint and validation error.
    <x-ui.select name="currency" :label="__('services.currency')" :options="['EGP' => 'EGP', 'USD' => 'USD']" value="EGP" />
    <x-ui.select name="type" :options="$types" :placeholder="__('ui.choose')" />

    $options: value => label. The selected option is old() after a failed submit, otherwise $value.
--}}
@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'id' => null,
])

@php
    $field = new \App\Support\Forms\FieldName($name);
    $id ??= $field->id();
    $error = ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($field->key());
    $describedBy = implode(' ', array_filter([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null]));
    $selected = (string) old($field->key(), $value instanceof \BackedEnum ? $value->value : $value);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <x-ui.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-ui.label>
    @endif

    <select
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class([
            'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs focus:outline-2 disabled:cursor-not-allowed disabled:bg-stone-50 disabled:text-stone-500',
            'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25' => ! $error,
            'border-red-400 focus:border-red-500 focus:outline-red-500/25' => $error,
        ]) }}
    >
        @if ($placeholder !== null)
            <option value="" @selected($selected === '')>{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
    @endif

    <x-ui.error :for="$name" :id="$id.'-error'" />
</div>
