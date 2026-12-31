{{-- Fields shared by the create and edit pages. Expects $service, $locales, $priceTypes, $typesWithAmount, $currencies, $imageUrl. --}}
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
                <x-ui.textarea
                    name="features[{{ $locale->value }}]"
                    :label="__('services.fields.features')"
                    :value="$service->exists ? $service->getTranslationWithoutFallback('features', $locale->value) : null"
                    :hint="__('services.hints.features', ['max' => \App\Modules\Catalog\Models\Service::MAX_FEATURES])"
                    rows="5"
                    maxlength="2500"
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

    <div class="mt-5 grid gap-5 sm:grid-cols-3">
        <x-ui.input name="delivery_days" type="number" inputmode="numeric" dir="ltr" min="1" max="365" :label="__('services.fields.delivery_days')" :value="$service->delivery_days" :hint="__('services.hints.delivery_days')" />
    </div>

    <div class="mt-5">
        <input type="hidden" name="is_active" value="0">
        <x-ui.checkbox name="is_active" :label="__('services.fields.is_active')" :checked="$service->is_active" :hint="__('services.hints.is_active')" />
    </div>
</x-ui.card>

<x-ui.card :title="__('services.addons.title')" :description="__('services.addons.intro')">
    @include('services.partials.addons')
</x-ui.card>

<x-ui.card :title="__('services.fields.image')" :description="__('services.hints.image')">
    <div class="flex flex-col gap-4">
        @if ($imageUrl !== null)
            <img src="{{ $imageUrl }}" alt="" class="aspect-[16/10] w-48 rounded-lg object-cover ring-1 ring-stone-200">
            <div>
                <input type="hidden" name="remove_image" value="0">
                <x-ui.checkbox name="remove_image" :label="__('services.fields.remove_image')" />
            </div>
        @endif

        <x-ui.file name="image" :label="__('services.fields.choose_image')" :hint="__('services.hints.image_file', ['max' => intdiv((int) config('media-library.max_file_size'), 1024 * 1024)])" accept="image/jpeg,image/png,image/webp" />
    </div>
</x-ui.card>
