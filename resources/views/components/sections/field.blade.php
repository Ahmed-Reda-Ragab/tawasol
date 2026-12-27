{{--
    One generated section field. $name is the full HTML name, e.g. content[ar][title].
    Repeaters render their items with Alpine; their sub-fields support text, textarea, select and toggle.
--}}
@props([
    'field',
    'name',
    'value' => null,
])

@php
    $label = __($field->label);
    $hint = $field->hint ? __($field->hint) : null;
@endphp

@switch($field->type())
    @case('text')
        <x-ui.input :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :maxlength="$field->maxLength" />
        @break

    @case('textarea')
        <x-ui.textarea :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :rows="$field->rows" :maxlength="$field->maxLength" />
        @break

    @case('rich_text')
        <x-ui.textarea :name="$name" :label="$label" :value="$value" :hint="$hint ?? __('sections.rich_text_hint')" :required="$field->required" rows="8" :maxlength="$field->maxLength" />
        @break

    @case('select')
        <x-ui.select
            :name="$name"
            :label="$label"
            :value="$value"
            :hint="$hint"
            :required="$field->required"
            :options="collect($field->options)->map(fn (string $optionLabel): string => __($optionLabel))->all()"
        />
        @break

    @case('toggle')
        <input type="hidden" name="{{ $name }}" value="0">
        <x-ui.checkbox :name="$name" :label="$label" :hint="$hint" :checked="(bool) $value" />
        @break

    @case('image')
        <div class="flex flex-col gap-1.5">
            <x-ui.label>{{ $label }}</x-ui.label>
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            <p class="text-sm text-stone-500">{{ __('sections.image_coming') }}</p>
        </div>
        @break

    @case('repeater')
        @include('components.sections.repeater', ['field' => $field, 'name' => $name, 'items' => is_array($value) ? array_values($value) : []])
        @break
@endswitch
