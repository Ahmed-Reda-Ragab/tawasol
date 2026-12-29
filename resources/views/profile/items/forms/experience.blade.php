{{-- The fields of a role. Expects $item (Experience), $locales and $months. --}}
<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <x-form.locale-tabs :locales="$locales">
        @foreach ($locales as $locale)
            <x-form.locale-panel :locale="$locale">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input
                        name="role[{{ $locale->value }}]"
                        :label="__('profile.experience.fields.role')"
                        :value="$item->getTranslationWithoutFallback('role', $locale->value)"
                        :hint="__('profile.experience.hints.role')"
                        :required="$loop->first"
                        maxlength="120"
                    />
                    <x-ui.input
                        name="organization[{{ $locale->value }}]"
                        :label="__('profile.experience.fields.organization')"
                        :value="$item->getTranslationWithoutFallback('organization', $locale->value)"
                        maxlength="120"
                    />
                    <x-ui.input
                        name="location[{{ $locale->value }}]"
                        :label="__('profile.experience.fields.location')"
                        :value="$item->getTranslationWithoutFallback('location', $locale->value)"
                        maxlength="120"
                    />
                </div>
                <x-ui.textarea
                    name="description[{{ $locale->value }}]"
                    :label="__('profile.experience.fields.description')"
                    :value="$item->getTranslationWithoutFallback('description', $locale->value)"
                    :hint="__('profile.experience.hints.description')"
                    rows="4"
                    maxlength="2000"
                />
            </x-form.locale-panel>
        @endforeach
    </x-form.locale-tabs>
</x-ui.card>

<x-ui.card :title="__('profile.form.dates')">
    <div x-data="{ current: @js((bool) old('is_current', $item->is_current)) }" class="flex flex-col gap-5">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.select name="start_month" :label="__('profile.experience.fields.start_month')" :options="$months" :value="$item->start_month" :placeholder="__('profile.form.choose_month')" required />
            <x-ui.input name="start_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.experience.fields.start_year')" :value="$item->start_year" min="1950" :max="now()->year + 10" required />
        </div>

        <div>
            <input type="hidden" name="is_current" value="0">
            <x-ui.checkbox name="is_current" :label="__('profile.experience.fields.is_current')" :hint="__('profile.experience.hints.is_current')" :checked="$item->is_current" x-model="current" />
        </div>

        <div x-show="! current" class="grid gap-5 sm:grid-cols-2">
            <x-ui.select name="end_month" :label="__('profile.experience.fields.end_month')" :options="$months" :value="$item->end_month" :placeholder="__('profile.form.choose_month')" />
            <x-ui.input name="end_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.experience.fields.end_year')" :value="$item->end_year" min="1950" :max="now()->year + 10" />
        </div>
    </div>
</x-ui.card>
