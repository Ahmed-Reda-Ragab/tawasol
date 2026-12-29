{{--
    One input of <x-sites.form>, drawn from a FormField in the page language (P1-39). Only that
    component uses it.

    - Text, email, phone and date get a <label>, autocomplete and inputmode; email, phone and
      date are left-to-right, free text is dir="auto".
    - A choice is a group of radios (up to four options, in a stacked form) or a menu; the
      service is always a menu. A yes/no question is two radios. The consent box carries the owner's text.
    - Required inputs are marked and carry required; an error from the last submit is printed
      under the input and linked to it with aria-describedby.

    <x-sites.form-field :field="$field" :locale="$locale" form-id="form-01j…" :value="old('name')" :error="$message" :styles="$styles" />
--}}
@props([
    'field',
    'locale',
    'formId',
    'value' => null,
    'error' => null,
    'styles' => [],
    'inline' => false,
])

@php
    $type = $field->type;
    $id = $formId.'-'.$field->key;
    $errorId = $id.'-error';
    $label = $field->label($locale);
    $language = $locale->value;
    $value = is_scalar($value) ? (string) $value : '';
    $invalid = filled($error);
    $required = $field->required;
    $isChoice = $type === \App\Modules\Sites\Enums\FormFieldType::Choice;
    $radios = $type === \App\Modules\Sites\Enums\FormFieldType::YesNo
        || ($isChoice && ! $inline && $field->key !== \App\Modules\Sites\DTOs\Forms\VisitorField::SERVICE && count($field->options) <= 4);
    $wide = $type === \App\Modules\Sites\Enums\FormFieldType::LongText
        || $type === \App\Modules\Sites\Enums\FormFieldType::Consent
        || $radios
        || $field->key === \App\Modules\Sites\DTOs\Forms\VisitorField::NAME
        || $field->isQuestion();
    $wrapper = $inline
        ? ($type === \App\Modules\Sites\Enums\FormFieldType::LongText || $type === \App\Modules\Sites\Enums\FormFieldType::Consent || $radios ? 'basis-full' : 'min-w-44 flex-1')
        : ($wide ? 'sm:col-span-2' : '');
    $leftToRight = in_array($type, [\App\Modules\Sites\Enums\FormFieldType::Email, \App\Modules\Sites\Enums\FormFieldType::Phone, \App\Modules\Sites\Enums\FormFieldType::Date], true);
    $inputType = match ($type) {
        \App\Modules\Sites\Enums\FormFieldType::Email => 'email',
        \App\Modules\Sites\Enums\FormFieldType::Phone => 'tel',
        \App\Modules\Sites\Enums\FormFieldType::Date => 'date',
        default => 'text',
    };
    $errorText = $styles['error'] ?? 'flex items-start gap-1.5 text-sm font-medium text-[color-mix(in_oklab,#dc2626_70%,currentColor)]';
    $fieldClass = $styles['field'].' aria-invalid:border-[color-mix(in_oklab,#dc2626_70%,currentColor)]'.($leftToRight ? ' rtl:text-end' : '');
@endphp

@if ($type === \App\Modules\Sites\Enums\FormFieldType::Consent)
    <div class="flex flex-col gap-2 {{ $wrapper }}" data-form-input="{{ $field->key }}">
        <label for="{{ $id }}" class="flex items-start gap-3 text-sm">
            <input
                type="checkbox"
                id="{{ $id }}"
                name="{{ $field->key }}"
                value="1"
                @checked(filter_var($value, FILTER_VALIDATE_BOOLEAN))
                @required($required)
                @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                class="mt-0.5 size-4 shrink-0 accent-primary"
            >
            <span dir="auto">{{ $label }}@if ($required)<span aria-hidden="true"> *</span>@endif</span>
        </label>
        @if ($invalid)
            <p id="{{ $errorId }}" data-form-error class="{{ $errorText }}">{{ $error }}</p>
        @endif
    </div>
@elseif ($radios)
    <fieldset class="flex min-w-0 flex-col gap-2 {{ $wrapper }}" data-form-input="{{ $field->key }}" @if ($invalid) aria-describedby="{{ $errorId }}" @endif>
        <legend class="mb-2 {{ $styles['label'] }}">
            <span dir="auto">{{ $label }}</span>@if ($required)<span aria-hidden="true"> *</span>@endif
        </legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($field->options as $option)
                <label class="{{ $styles['choice'] }}">
                    <input
                        type="radio"
                        name="{{ $field->key }}"
                        value="{{ $option->value }}"
                        @checked($value === $option->value)
                        @required($required)
                        @if ($invalid) aria-invalid="true" @endif
                        class="size-4 shrink-0 accent-primary"
                    >
                    <span dir="auto">{{ $option->label($locale) }}</span>
                </label>
            @endforeach
        </div>
        @if ($invalid)
            <p id="{{ $errorId }}" data-form-error class="{{ $errorText }}">{{ $error }}</p>
        @endif
    </fieldset>
@else
    <div class="flex min-w-0 flex-col gap-2 {{ $wrapper }}" data-form-input="{{ $field->key }}">
        <label for="{{ $id }}" class="{{ $styles['label'] }}">
            <span dir="auto">{{ $label }}</span>@if ($required)<span aria-hidden="true"> *</span>@endif
        </label>

        @if ($isChoice)
            <select
                id="{{ $id }}"
                name="{{ $field->key }}"
                @required($required)
                @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                class="{{ $fieldClass }}"
            >
                <option value="">{{ __('forms.choose', [], $language) }}</option>
                @foreach ($field->options as $option)
                    <option value="{{ $option->value }}" @selected($value === $option->value)>{{ $option->label($locale) }}</option>
                @endforeach
            </select>
        @elseif ($type === \App\Modules\Sites\Enums\FormFieldType::LongText)
            <textarea
                id="{{ $id }}"
                name="{{ $field->key }}"
                rows="4"
                dir="auto"
                @if ($field->maxLength() !== null) maxlength="{{ $field->maxLength() }}" @endif
                @required($required)
                @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                class="{{ $fieldClass }}"
            >{{ $value }}</textarea>
        @else
            <input
                type="{{ $inputType }}"
                id="{{ $id }}"
                name="{{ $field->key }}"
                value="{{ $value }}"
                dir="{{ $leftToRight ? 'ltr' : 'auto' }}"
                @if ($field->autocomplete !== null) autocomplete="{{ $field->autocomplete }}" @endif
                @if ($field->inputmode !== null) inputmode="{{ $field->inputmode }}" @endif
                @if ($field->maxLength() !== null && $type !== \App\Modules\Sites\Enums\FormFieldType::Date) maxlength="{{ $field->maxLength() }}" @endif
                @if ($field->startsToday()) min="{{ now()->toDateString() }}" @endif
                @required($required)
                @if ($invalid) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                class="{{ $fieldClass }}"
            >
        @endif

        @if ($invalid)
            <p id="{{ $errorId }}" data-form-error class="{{ $errorText }}">{{ $error }}</p>
        @endif
    </div>
@endif
