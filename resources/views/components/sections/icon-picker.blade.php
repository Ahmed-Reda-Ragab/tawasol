{{--
    An icon field (IconField): a grid of radio buttons, one per icon, each named for screen
    readers. Arrow keys move between icons like any radio group. Without `required` the
    first choice is "No icon".

    <x-sections.icon-picker name="content[ar][icon]" :label="__('…')" :icons="$field->icons()" :value="$value" />
--}}
@props([
    'name',
    'label',
    'icons',
    'value' => null,
    'hint' => null,
    'required' => false,
])

@php
    $id = (new \App\Support\Forms\FieldName($name))->id();
    $current = is_string($value) ? $value : '';
    $option = 'flex aspect-square cursor-pointer items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-600 hover:border-stone-300 hover:text-stone-900 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:text-brand-700 has-checked:ring-2 has-checked:ring-brand-500/20 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600';
@endphp

<fieldset @if ($hint) aria-describedby="{{ $id }}-hint" @endif class="flex flex-col gap-1.5">
    <legend class="mb-1.5 text-sm font-medium text-stone-800 first-letter:uppercase">
        {{ $label }}
        @if ($required)
            <span class="text-red-600" aria-hidden="true">*</span>
        @endif
    </legend>

    <div class="grid grid-cols-6 gap-2 sm:grid-cols-8 xl:grid-cols-10">
        @unless ($required)
            <label class="{{ $option }}" title="{{ __('editor.icons.none') }}">
                <input type="radio" name="{{ $name }}" value="" class="sr-only" data-field-focus @checked($current === '')>
                <x-ui.icon name="x" class="size-4 text-stone-400" />
                <span class="sr-only">{{ __('editor.icons.none') }}</span>
            </label>
        @endunless

        @foreach ($icons as $icon)
            @php
                $iconLabel = \Illuminate\Support\Facades\Lang::has('editor.icons.'.$icon) ? __('editor.icons.'.$icon) : \Illuminate\Support\Str::headline($icon);
            @endphp
            <label class="{{ $option }}" title="{{ $iconLabel }}">
                <input type="radio" name="{{ $name }}" value="{{ $icon }}" class="sr-only" @if ($required && $loop->first) data-field-focus @endif @checked($current === $icon)>
                <x-ui.icon :name="$icon" class="size-5" />
                <span class="sr-only">{{ $iconLabel }}</span>
            </label>
        @endforeach
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-500">{{ $hint }}</p>
    @endif
</fieldset>
