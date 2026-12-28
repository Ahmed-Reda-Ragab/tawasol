{{--
    The standard fields of a form section (FormFieldsField, P1-39): one row per field the form
    offers, with a "Show" and a "Required" checkbox. Entered once for every language.
    Alpine: formFields (resources/js/editor/fields/form-fields.js).

    <x-sections.form-fields :field="$field" name="content[ar][fields]" :value="$value" />

    - Posts content[{lang}][fields][{key}][shown|required] as 1 or 0 (a hidden 0 before each box).
    - A locked field (the name, a call-back's phone) shows two ticked, disabled boxes and posts
      nothing: the server keeps it shown and required.
    - "Required" is turned off and disabled while its field is hidden.
    - The text under the table says why the name is always asked and why the phone or the email
      must stay required; a warning shows while neither is, and the server refuses to save it.
--}}
@props([
    'field',
    'name',
    'value' => null,
])

@php
    $settings = $field->sanitize($value);
    $id = (new \App\Support\Forms\FieldName($name))->id();
    $box = 'size-4 rounded border-stone-300 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50';
    $offersReplyChannel = collect($field->visitorFields)->contains(fn ($visitor): bool => in_array($visitor->key, \App\Modules\Sites\DTOs\Forms\VisitorField::REPLY_CHANNELS, true));
@endphp

<fieldset x-data="formFields" x-on:change="changed($event)" data-form-fields class="flex min-w-0 flex-col gap-2" aria-describedby="{{ $id }}-why">
    <legend class="mb-1.5 text-sm font-medium text-stone-800 first-letter:uppercase">{{ __($field->label) }}</legend>

    @if ($field->hint)
        <p class="-mt-1 text-sm text-stone-500">{{ __($field->hint) }}</p>
    @endif

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs text-stone-600">
                <tr>
                    <th scope="col" class="px-3 py-2 text-start font-medium">{{ __('editor.form_fields.field') }}</th>
                    <th scope="col" class="w-20 px-3 py-2 text-center font-medium">{{ __('editor.form_fields.shown') }}</th>
                    <th scope="col" class="w-20 px-3 py-2 text-center font-medium">{{ __('editor.form_fields.required') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($field->visitorFields as $visitor)
                    @php
                        $row = $settings[$visitor->key];
                        $rowName = $name.'['.$visitor->key.']';
                        $fieldLabel = __($visitor->label);
                    @endphp
                    <tr data-form-field="{{ $visitor->key }}" @if ($visitor->locked) data-locked="true" @endif>
                        <th scope="row" class="px-3 py-2 text-start font-normal text-stone-800">
                            {{ $fieldLabel }}
                            @if ($visitor->locked)
                                <span class="ms-1 text-xs text-stone-500">({{ __('editor.form_fields.always') }})</span>
                            @endif
                        </th>
                        <td class="px-3 py-2 text-center">
                            @if ($visitor->locked)
                                <input type="checkbox" checked disabled class="{{ $box }}" aria-label="{{ __('editor.form_fields.show', ['field' => $fieldLabel]) }}">
                            @else
                                <input type="hidden" name="{{ $rowName }}[shown]" value="0">
                                <input type="checkbox" name="{{ $rowName }}[shown]" value="1" data-shown @checked($row['shown']) class="{{ $box }}" aria-label="{{ __('editor.form_fields.show', ['field' => $fieldLabel]) }}" @if ($loop->first) data-field-focus @endif>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if ($visitor->locked)
                                <input type="checkbox" checked disabled class="{{ $box }}" aria-label="{{ __('editor.form_fields.require', ['field' => $fieldLabel]) }}">
                            @else
                                <input type="hidden" name="{{ $rowName }}[required]" value="0">
                                <input type="checkbox" name="{{ $rowName }}[required]" value="1" data-required @checked($row['required']) @disabled(! $row['shown']) class="{{ $box }}" aria-label="{{ __('editor.form_fields.require', ['field' => $fieldLabel]) }}">
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p id="{{ $id }}-why" class="text-sm text-stone-500">{{ __('editor.form_fields.why') }}</p>

    @if ($offersReplyChannel)
        <p x-cloak x-show="noReplyChannel" role="alert" class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ __('editor.form_fields.no_reply') }}</p>
    @endif
</fieldset>
