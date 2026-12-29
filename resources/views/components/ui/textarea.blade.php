{{--
    Multi-line text with label, hint and validation error.
    <x-ui.textarea name="bio[ar]" :label="__('profile.bio')" rows="6" />

    Inside <x-form.locale-panel> the field takes the panel's language and direction.
    bag="…" reads the error from a named error bag.
--}}
@aware([
    'locale' => null,
])

@props([
    'name',
    'label' => null,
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
    $contentLocale = $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::tryFrom((string) $locale);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <x-ui.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-ui.label>
    @endif

    <textarea
        name="{{ $name }}"
        id="{{ $id }}"
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(array_filter(['rows' => 4, 'dir' => $contentLocale?->direction(), 'lang' => $contentLocale?->value]))->class([
            'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-stone-900 shadow-xs placeholder:text-stone-400 focus:outline-2 disabled:cursor-not-allowed disabled:bg-stone-50 disabled:text-stone-500',
            'border-stone-300 focus:border-brand-500 focus:outline-brand-500/25' => ! $error,
            'border-red-400 focus:border-red-500 focus:outline-red-500/25' => $error,
        ]) }}
    >{{ old($field->key(), $value) }}</textarea>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
    @endif

    <x-ui.error :for="$name" :id="$id.'-error'" :bag="$bag" />
</div>
