{{--
    One input of <x-sites.form>, drawn from a FormField in the page language (P1-39). Only that
    component uses it.

    - Text, email, phone and date get a <label>, autocomplete and inputmode; email, phone and
      date are left-to-right, free text is dir="auto".
    - A choice is a group of radios (up to four options, in a stacked form) or a menu; the
      service is always a menu. A yes/no question is two radios. The consent box carries the owner's text.
    - A question with several answers is a group of checkboxes. A question asked after another's
      answer (S26) carries data-depends-on too, and becomes required only while it shows.
    - A question that takes files (S27) is a file input with its limits under it; the script
      checks them before sending. Without JavaScript a refused form asks for the files again.
    - Required inputs are marked and carry required; an error from the last submit is printed
      under the input and linked to it with aria-describedby, like the hint, when there is one.
    - A time is left-to-right too. The appointment's specific time carries data-depends-on, so
      the script shows it only when the visitor picks "a specific time".
    - A date with open-days (ISO weekdays) carries data-open-days and data-closed-message; the
      script refuses a day outside them.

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
    'hint' => null,
    'openDays' => null,
    'closedMessage' => null,
])

@php
    $type = $field->type;
    $id = $formId.'-'.$field->key;
    $errorId = $id.'-error';
    $hintId = $id.'-hint';
    $isFile = $type === \App\Modules\Sites\Enums\FormFieldType::File;
    $fileLimits = $isFile ? \App\Modules\Sites\DTOs\Forms\FormSchema::fileLimits() : [];
    $hint = $isFile ? __('forms.files.hint', $fileLimits, $locale->value) : $hint;
    $hint = is_string($hint) && trim($hint) !== '' ? trim($hint) : null;
    $invalid = filled($error);
    $describedBy = trim(($invalid ? $errorId : '').' '.($hint !== null ? $hintId : ''));
    $dependsOn = $field->key === \App\Modules\Sites\DTOs\Forms\VisitorField::PREFERRED_TIME
        ? ['on' => \App\Modules\Sites\DTOs\Forms\VisitorField::TIME_PREFERENCE, 'value' => \App\Modules\Sites\DTOs\Forms\VisitorField::SPECIFIC_TIME]
        : ($field->showWhen !== null ? ['on' => $field->showWhen['key'], 'value' => $field->showWhen['value']] : null);
    $label = $field->label($locale);
    $language = $locale->value;
    $chosen = is_array($value) ? $value : [];
    $value = is_scalar($value) ? (string) $value : '';
    $required = $field->required;
    $requiredNow = $required && $field->showWhen === null;
    $many = $type === \App\Modules\Sites\Enums\FormFieldType::MultiChoice;
    $isChoice = $type === \App\Modules\Sites\Enums\FormFieldType::Choice;
    $radios = $type === \App\Modules\Sites\Enums\FormFieldType::YesNo
        || $many
        || ($isChoice && ! $inline && $field->key !== \App\Modules\Sites\DTOs\Forms\VisitorField::SERVICE && count($field->options) <= 4);
    $wide = $type === \App\Modules\Sites\Enums\FormFieldType::LongText
        || $type === \App\Modules\Sites\Enums\FormFieldType::Consent
        || $radios
        || $field->key === \App\Modules\Sites\DTOs\Forms\VisitorField::NAME
        || $field->isQuestion();
    $wrapper = $inline
        ? ($type === \App\Modules\Sites\Enums\FormFieldType::LongText || $type === \App\Modules\Sites\Enums\FormFieldType::Consent || $radios ? 'basis-full' : 'min-w-44 flex-1')
        : ($wide ? 'sm:col-span-2' : '');
    $leftToRight = in_array($type, [\App\Modules\Sites\Enums\FormFieldType::Email, \App\Modules\Sites\Enums\FormFieldType::Phone, \App\Modules\Sites\Enums\FormFieldType::Date, \App\Modules\Sites\Enums\FormFieldType::Time, \App\Modules\Sites\Enums\FormFieldType::Number], true);
    $inputType = match ($type) {
        \App\Modules\Sites\Enums\FormFieldType::Email => 'email',
        \App\Modules\Sites\Enums\FormFieldType::Phone => 'tel',
        \App\Modules\Sites\Enums\FormFieldType::Date => 'date',
        \App\Modules\Sites\Enums\FormFieldType::Time => 'time',
        default => 'text',
    };
    $openDays = $type === \App\Modules\Sites\Enums\FormFieldType::Date && is_array($openDays) && $openDays !== [] ? $openDays : null;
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
                @required($requiredNow)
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
    <fieldset class="flex min-w-0 flex-col gap-2 {{ $wrapper }}" data-form-input="{{ $field->key }}" @if ($dependsOn !== null) data-depends-on="{{ $dependsOn['on'] }}" data-depends-value="{{ $dependsOn['value'] }}" @if (! $required) data-depends-optional @endif @endif @if ($invalid) aria-describedby="{{ $errorId }}" @endif>
        <legend class="mb-2 {{ $styles['label'] }}">
            <span dir="auto">{{ $label }}</span>@if ($required)<span aria-hidden="true"> *</span>@endif
        </legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($field->options as $option)
                <label class="{{ $styles['choice'] }}">
                    <input
                        type="{{ $many ? 'checkbox' : 'radio' }}"
                        name="{{ $field->key }}{{ $many ? '[]' : '' }}"
                        value="{{ $option->value }}"
                        @checked($many ? in_array($option->value, $chosen, true) : $value === $option->value)
                        @required($requiredNow && ! $many)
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
    <div class="flex min-w-0 flex-col gap-2 {{ $wrapper }}" data-form-input="{{ $field->key }}" @if ($dependsOn !== null) data-depends-on="{{ $dependsOn['on'] }}" data-depends-value="{{ $dependsOn['value'] }}" @if ($field->showWhen !== null && ! $required) data-depends-optional @endif @endif>
        <label for="{{ $id }}" class="{{ $styles['label'] }}">
            <span dir="auto">{{ $label }}</span>@if ($required)<span aria-hidden="true"> *</span>@endif
        </label>

        @if ($isChoice)
            <select
                id="{{ $id }}"
                name="{{ $field->key }}"
                @required($requiredNow)
                @if ($invalid) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($hint !== null) data-hint="{{ $hintId }}" @endif
                class="{{ $fieldClass }}"
            >
                <option value="">{{ __('forms.choose', [], $language) }}</option>
                @foreach ($field->options as $option)
                    <option value="{{ $option->value }}" @selected($value === $option->value)>{{ $option->label($locale) }}</option>
                @endforeach
            </select>
        @elseif ($isFile)
            <input
                type="file"
                id="{{ $id }}"
                name="{{ $field->key }}[]"
                multiple
                accept="{{ collect((array) config('sites.forms.files.extensions'))->map(fn (string $extension): string => '.'.$extension)->implode(',') }}"
                data-max-files="{{ $fileLimits['count'] }}"
                data-max-bytes="{{ (int) config('sites.forms.files.max_kb') * 1024 }}"
                data-count-message="{{ __('forms.files.count', $fileLimits, $language) }}"
                data-size-message="{{ __('forms.files.size', $fileLimits, $language) }}"
                data-type-message="{{ __('forms.files.type', $fileLimits, $language) }}"
                @required($requiredNow)
                @if ($invalid) aria-invalid="true" @endif
                aria-describedby="{{ $describedBy }}"
                data-hint="{{ $hintId }}"
                class="{{ $fieldClass }} file:me-3 file:cursor-pointer file:rounded-site file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-on-primary"
            >
        @elseif ($type === \App\Modules\Sites\Enums\FormFieldType::LongText)
            <textarea
                id="{{ $id }}"
                name="{{ $field->key }}"
                rows="4"
                dir="auto"
                @if ($field->maxLength() !== null) maxlength="{{ $field->maxLength() }}" @endif
                @required($requiredNow)
                @if ($invalid) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($hint !== null) data-hint="{{ $hintId }}" @endif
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
                @if ($openDays !== null) data-open-days="{{ implode(',', $openDays) }}" data-closed-message="{{ $closedMessage }}" @endif
                @required($requiredNow)
                @if ($invalid) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @if ($hint !== null) data-hint="{{ $hintId }}" @endif
                class="{{ $fieldClass }}"
            >
        @endif

        @if ($hint !== null)
            <p id="{{ $hintId }}" class="{{ $styles['note'] ?? 'text-sm text-muted' }}" dir="auto">{{ $hint }}</p>
        @endif

        @if ($invalid)
            <p id="{{ $errorId }}" data-form-error class="{{ $errorText }}">{{ $error }}</p>
        @endif
    </div>
@endif
