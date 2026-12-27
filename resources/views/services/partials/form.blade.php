{{-- Fields shared by the create and edit pages. Expects $service, $locales, $priceTypes, $typesWithAmount, $currencies. --}}
@php
    $amount = $service->price_amount !== null ? rtrim(rtrim(number_format($service->price_amount / 100, 2, '.', ''), '0'), '.') : null;
@endphp

<x-ui.card :title="__('services.sections.content')" :description="__('services.sections.content_intro', ['language' => $locales[0]->nativeName()])">
    <x-form.locale-tabs :locales="$locales">
        @foreach ($locales as $locale)
            <x-form.locale-panel :locale="$locale">
                <x-ui.input
                    name="name[{{ $locale->value }}]"
                    :label="__('services.fields.name')"
                    :value="$service->exists ? $service->getTranslationWithoutFallback('name', $locale->value) : null"
                    :required="$loop->first"
                    maxlength="120"
                />
                <x-ui.textarea
                    name="summary[{{ $locale->value }}]"
                    :label="__('services.fields.summary')"
                    :value="$service->exists ? $service->getTranslationWithoutFallback('summary', $locale->value) : null"
                    :hint="__('services.hints.summary')"
                    rows="2"
                    maxlength="300"
                />
                <x-ui.textarea
                    name="description[{{ $locale->value }}]"
                    :label="__('services.fields.description')"
                    :value="$service->exists ? $service->getTranslationWithoutFallback('description', $locale->value) : null"
                    :hint="__('services.hints.description')"
                    rows="5"
                    maxlength="5000"
                />
            </x-form.locale-panel>
        @endforeach
    </x-form.locale-tabs>
</x-ui.card>

<x-ui.card :title="__('services.sections.price')" :description="__('services.sections.price_intro')">
    <div
        x-data="{ type: @js(old('price_type', $service->price_type?->value)), withAmount: @js($typesWithAmount) }"
        class="grid gap-5 sm:grid-cols-3"
    >
        <x-ui.select name="price_type" :label="__('services.fields.price_type')" :options="$priceTypes" :value="$service->price_type?->value" x-model="type" required />

        <div x-show="withAmount.includes(type)" class="contents">
            <x-ui.input name="price_amount" type="text" inputmode="decimal" dir="ltr" :label="__('services.fields.price_amount')" :value="$amount" :hint="__('services.hints.price_amount')" />
            <x-ui.select name="currency" :label="__('services.fields.currency')" :options="$currencies" :value="$service->currency" />
        </div>
    </div>

    <div class="mt-5">
        <input type="hidden" name="is_active" value="0">
        <x-ui.checkbox name="is_active" :label="__('services.fields.is_active')" :checked="$service->is_active" :hint="__('services.hints.is_active')" />
    </div>
</x-ui.card>
