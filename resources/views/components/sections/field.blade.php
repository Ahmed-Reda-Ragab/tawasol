{{--
    One generated section field, chosen by Field::type(). Every field type has a case here; a
    new type needs one too (and one in <x-sections.item-field> if lists may hold it).

    <x-sections.field :field="$field" name="content[ar][title]" :value="…" />

    - $name: the full HTML name of the value. For a list it names the first language's list;
      the list widget builds every language's names itself from $content and $locales.
    - Inside <x-form.locale-panel> the field is translated: its input takes the panel's lang
      and dir, and carries data-translation so the tabs can count missing translations.
    - The wrapper's data-field holds the error key (content.ar.title). The editor shows a 422
      message for that key in its [data-field-error].
    - $images and $media feed the image and list widgets (see <x-sections.form>).
--}}
@aware([
    'locale' => null,
])

@props([
    'field',
    'name',
    'value' => null,
    'content' => [],
    'locales' => [],
    'images' => [],
    'media' => null,
])

@php
    $label = __($field->label);
    $hint = $field->hint ? __($field->hint) : null;
    $fieldName = new \App\Support\Forms\FieldName($name);
    $contentLocale = $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::tryFrom((string) $locale);
    $isTranslation = $contentLocale !== null && $field->translatable() && ! $field instanceof \App\Modules\Sites\DTOs\Fields\RepeaterField;
    $translationKey = $isTranslation ? $field->key : null;
    $translationRequired = $isTranslation && $field->required ? 'true' : null;
    $invalidClasses = 'aria-invalid:border-red-400 aria-invalid:focus:border-red-500 aria-invalid:focus:outline-red-500/25';
@endphp

<div data-field="{{ $fieldName->key() }}" @if ($isTranslation) data-locale="{{ $contentLocale->value }}" @endif class="flex flex-col gap-1.5">
    @switch($field->type())
        @case('text')
            <x-ui.input :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :maxlength="$field->maxLength" :data-translation="$translationKey" :data-translation-required="$translationRequired" :class="$invalidClasses" />
            @break

        @case('textarea')
            <x-ui.textarea :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :rows="$field->rows" :maxlength="$field->maxLength" :data-translation="$translationKey" :data-translation-required="$translationRequired" :class="$invalidClasses" />
            @break

        @case('rich_text')
            <x-ui.textarea :name="$name" :label="$label" :value="$value" :hint="$hint ?? __('sections.rich_text_hint')" :required="$field->required" rows="8" :maxlength="$field->maxLength" :data-translation="$translationKey" :data-translation-required="$translationRequired" :class="$invalidClasses" />
            @break

        @case('select')
            <x-ui.select
                :name="$name"
                :label="$label"
                :value="$value"
                :hint="$hint"
                :required="$field->required"
                :options="collect($field->options)->map(fn (string $optionLabel): string => __($optionLabel))->all()"
                :class="$invalidClasses"
            />
            @break

        @case('toggle')
            <input type="hidden" name="{{ $name }}" value="0">
            <x-ui.checkbox :name="$name" :label="$label" :hint="$hint" :checked="(bool) $value" />
            @break

        @case('cv_toggle')
            @php
                $cvLocales = app(\App\Modules\Profile\Contracts\ProfileCvs::class)->locales();
            @endphp
            @if ($cvLocales !== [])
                <input type="hidden" name="{{ $name }}" value="0">
                <x-ui.checkbox
                    :name="$name"
                    :label="$label"
                    :hint="__($field->hint ?? 'sections.hints.show_cv', ['languages' => collect($cvLocales)->map(fn (\App\Enums\Locale $cvLocale): string => $cvLocale->nativeName())->join(__('sections.list_separator'))])"
                    :checked="(bool) $value"
                />
            @else
                <input type="hidden" name="{{ $name }}" value="{{ $value ? '1' : '0' }}">
                <p class="text-sm text-stone-500" data-cv-missing>
                    {{ __('sections.hints.show_cv_missing') }}
                    <a href="{{ route('profile.edit') }}#cv" class="font-medium text-brand-700 hover:underline">{{ __('sections.hints.show_cv_upload') }}</a>
                </p>
            @endif
            @break

        @case('number')
            <x-ui.input
                type="number"
                :name="$name"
                :label="$label"
                :value="$value"
                :hint="$hint"
                :required="$field->required"
                :min="$field->min"
                :max="$field->max"
                :step="$field->step ?? ($field->decimals > 0 ? 1 / (10 ** $field->decimals) : 1)"
                :inputmode="$field->decimals > 0 ? 'decimal' : 'numeric'"
                dir="ltr"
                :class="$invalidClasses.' max-w-48'"
            />
            @break

        @case('phone')
            <x-ui.input type="tel" :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" maxlength="30" inputmode="tel" autocomplete="tel" dir="ltr" :class="$invalidClasses.' max-w-72'" />
            @break

        @case('url')
            <x-sections.url-input :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :class="$invalidClasses" />
            @break

        @case('icon')
            <x-sections.icon-picker :name="$name" :label="$label" :value="$value" :hint="$hint" :required="$field->required" :icons="$field->icons()" />
            @break

        @case('image')
            <x-sections.image-picker
                :name="$name"
                :label="$label"
                :value="is_string($value) ? $value : null"
                :hint="$hint"
                :required="$field->required"
                :image="is_string($value) ? ($images[$value] ?? null) : null"
                :media="$media"
            />
            @break

        @case('form_fields')
            <x-sections.form-fields :field="$field" :name="$name" :value="$value" />
            @break

        @case('services')
            <x-sections.service-picker :field="$field" :name="$name" :label="$label" :value="$value" :hint="$hint" :locales="$locales" />
            @break

        @case('repeater')
        @case('gallery')
            <x-sections.repeater :field="$field" :content="$content" :locales="$locales" :images="$images" :media="$media" />
            @break

        @default
            @php
                throw new InvalidArgumentException('No editor control for the field type ['.$field->type().'].');
            @endphp
    @endswitch

    <p id="{{ $fieldName->id() }}-live-error" data-field-error hidden class="text-sm text-red-600"></p>
</div>
