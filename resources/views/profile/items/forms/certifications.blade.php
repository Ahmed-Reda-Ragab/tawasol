{{-- The fields of a certificate. Expects $item (Certification), $locales and $months. --}}
<x-ui.card :title="__('profile.form.details')" :description="__('profile.form.details_intro', ['language' => $locales[0]->nativeName()])">
    <div class="flex flex-col gap-5">
        <x-form.locale-tabs :locales="$locales">
            @foreach ($locales as $locale)
                <x-form.locale-panel :locale="$locale">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.input
                            name="name[{{ $locale->value }}]"
                            :label="__('profile.certifications.fields.name')"
                            :value="$item->getTranslationWithoutFallback('name', $locale->value)"
                            :hint="__('profile.certifications.hints.name')"
                            :required="$loop->first"
                            maxlength="160"
                        />
                        <x-ui.input
                            name="issuer[{{ $locale->value }}]"
                            :label="__('profile.certifications.fields.issuer')"
                            :value="$item->getTranslationWithoutFallback('issuer', $locale->value)"
                            maxlength="160"
                        />
                    </div>
                </x-form.locale-panel>
            @endforeach
        </x-form.locale-tabs>

        <x-ui.input name="credential_url" type="url" :label="__('profile.certifications.fields.credential_url')" :value="$item->credential_url" :hint="__('profile.certifications.hints.credential_url')" maxlength="255" />
    </div>
</x-ui.card>

<x-ui.card :title="__('profile.form.dates')" :description="__('profile.certifications.hints.expiry')">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-ui.select name="issued_month" :label="__('profile.certifications.fields.issued_month')" :options="$months" :value="$item->issued_month" :placeholder="__('profile.form.choose_month')" />
        <x-ui.input name="issued_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.certifications.fields.issued_year')" :value="$item->issued_year" min="1950" :max="now()->year + 10" />
        <x-ui.select name="expiry_month" :label="__('profile.certifications.fields.expiry_month')" :options="$months" :value="$item->expiry_month" :placeholder="__('profile.form.choose_month')" />
        <x-ui.input name="expiry_year" type="number" inputmode="numeric" dir="ltr" :label="__('profile.certifications.fields.expiry_year')" :value="$item->expiry_year" min="1950" :max="now()->year + 10" />
    </div>
</x-ui.card>
