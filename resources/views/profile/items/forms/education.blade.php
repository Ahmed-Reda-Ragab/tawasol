{{-- The fields of a degree or course. Expects $item (Education) and $locales. --}}
<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <x-form.locale-tabs :locales="$locales">
        @foreach ($locales as $locale)
            <x-form.locale-panel :locale="$locale">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input
                        name="degree[{{ $locale->value }}]"
                        :label="__('profile.education.fields.degree')"
                        :value="$item->getTranslationWithoutFallback('degree', $locale->value)"
                        :hint="__('profile.education.hints.degree')"
                        :required="$loop->first"
                        maxlength="120"
                    />
                    <x-ui.input
                        name="institution[{{ $locale->value }}]"
                        :label="__('profile.education.fields.institution')"
                        :value="$item->getTranslationWithoutFallback('institution', $locale->value)"
                        maxlength="160"
                    />
                    <x-ui.input
                        name="field[{{ $locale->value }}]"
                        :label="__('profile.education.fields.field')"
                        :value="$item->getTranslationWithoutFallback('field', $locale->value)"
                        maxlength="120"
                    />
                </div>
                <x-ui.textarea
                    name="description[{{ $locale->value }}]"
                    :label="__('profile.education.fields.description')"
                    :value="$item->getTranslationWithoutFallback('description', $locale->value)"
                    rows="3"
                    maxlength="1000"
                />
            </x-form.locale-panel>
        @endforeach
    </x-form.locale-tabs>
</x-ui.card>

<x-ui.card :title="__('profile.form.dates')" :description="__('profile.education.hints.years')">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-ui.input name="start_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.education.fields.start_year')" :value="$item->start_year" min="1950" :max="now()->year + 10" />
        <x-ui.input name="end_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.education.fields.end_year')" :value="$item->end_year" min="1950" :max="now()->year + 10" />
    </div>
</x-ui.card>
