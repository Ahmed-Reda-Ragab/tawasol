{{--
    A link field (UrlField): plain text, left-to-right in every language, with a live
    warning when the value would be refused. The check mirrors UrlField::isAllowed in
    resources/js/editor/fields/url.js; the server still decides.

    <x-sections.url-input name="content[ar][link]" :label="__('…')" :value="$value" />
--}}
@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'required' => false,
])

@php
    $id = (new \App\Support\Forms\FieldName($name))->id();
@endphp

<div x-data="urlField(@js(is_string($value) ? $value : ''))" class="flex flex-col gap-1.5">
    <x-ui.input
        type="text"
        :name="$name"
        :label="$label"
        :value="$value"
        :hint="$hint ?? __('editor.url.hint')"
        :required="$required"
        :maxlength="\App\Modules\Sites\DTOs\Fields\UrlField::MAX_LENGTH"
        dir="ltr"
        inputmode="url"
        autocomplete="off"
        spellcheck="false"
        x-model="url"
        {{ $attributes }}
    />

    <p id="{{ $id }}-warning" class="text-sm text-amber-700" aria-live="polite">
        <span x-cloak x-show="! allowed()">{{ __('editor.url.invalid') }}</span>
    </p>
</div>
