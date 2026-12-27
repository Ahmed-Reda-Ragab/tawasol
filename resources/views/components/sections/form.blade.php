{{--
    The settings form of one section, generated from its type's fields (plan §5.7).

    <x-sections.form :type="$registry->find($section->type)" :content="$section->content" :locales="$website->languages()" />

    Fields post as content[{locale}][{field}]; with more than one language they sit in language tabs.
--}}
@props([
    'type',
    'content' => [],
    'locales',
])

<x-form.locale-tabs :locales="$locales">
    @foreach ($locales as $locale)
        <x-form.locale-panel :locale="$locale">
            @foreach ($type->fields() as $field)
                <x-sections.field
                    :field="$field"
                    :name="\App\Modules\Sites\Services\SectionForm::PREFIX.'['.$locale->value.']['.$field->key.']'"
                    :value="$content[$locale->value][$field->key] ?? null"
                />
            @endforeach
        </x-form.locale-panel>
    @endforeach
</x-form.locale-tabs>
