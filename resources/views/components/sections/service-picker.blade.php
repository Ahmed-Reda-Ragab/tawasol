{{--
    Services picked from the owner's catalog (a ServicesField), read through the Catalog contract:
    its active services in the owner's order, named in the first website language that has a
    name, each with its price. With $field->pricedOnly, a service whose price is hidden is not offered.

    <x-sections.service-picker :field="$field" name="content[ar][services]" :label="…" :value="[…]" :locales="$locales" />

    - Several ($field->multiple): a checkbox per service, posting content[{lang}][key][]. Ticking
      none posts nothing, which the section reads as "every service".
    - One: a select that starts with "None", posting content[{lang}][key].
    A choice that is no longer offered (a paused service) is dropped at the next save.
--}}
@props([
    'field',
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'locales' => [],
])

@php
    $catalog = app(\App\Modules\Catalog\Contracts\ServiceCatalog::class);
    $services = [];

    foreach ($locales as $locale) {
        foreach ($catalog->active($locale) as $card) {
            if ($field->pricedOnly && $card->price === null) {
                continue;
            }

            $services[$card->id] ??= $card;
        }
    }

    $fieldName = new \App\Support\Forms\FieldName($name);
    $id = $fieldName->id();
    $chosen = $field->multiple ? \App\Modules\Sites\DTOs\Fields\ServicesField::ids($value) : (is_string($value) ? $value : '');
@endphp

@if ($services === [])
    <div class="flex flex-col gap-1.5" data-service-picker>
        <p class="text-sm font-medium text-stone-800 first-letter:uppercase">{{ $label }}</p>
        <p class="rounded-lg border border-dashed border-stone-300 bg-white p-3 text-sm text-stone-600">
            {{ __($field->pricedOnly ? 'editor.services_picker.empty_priced' : 'editor.services_picker.empty') }}
            <a href="{{ route('services.index') }}" class="font-medium text-brand-700 underline hover:text-brand-800">{{ __('editor.services_picker.manage') }}</a>
        </p>
    </div>
@elseif ($field->multiple)
    <fieldset class="flex flex-col gap-2" data-service-picker @if ($hint) aria-describedby="{{ $id }}-hint" @endif>
        <legend class="mb-1 text-sm font-medium text-stone-800 first-letter:uppercase">{{ $label }}</legend>
        @if ($hint)
            <p id="{{ $id }}-hint" class="-mt-1 text-sm text-stone-500">{{ $hint }}</p>
        @endif

        <ul class="flex flex-col divide-y divide-stone-100 rounded-lg border border-stone-200 bg-white">
            @foreach ($services as $service)
                <li class="flex items-start gap-3 px-3 py-2.5">
                    <input
                        type="checkbox"
                        name="{{ $name }}[]"
                        id="{{ $id }}-{{ $loop->index }}"
                        value="{{ $service->id }}"
                        @checked(in_array($service->id, $chosen, true))
                        class="mt-0.5 size-4 shrink-0 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                    <label for="{{ $id }}-{{ $loop->index }}" class="flex min-w-0 flex-1 flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 text-sm">
                        <span class="text-stone-800" dir="auto">{{ $service->name }}</span>
                        @if ($service->price !== null)
                            <bdi class="text-stone-500">{{ $service->price }}</bdi>
                        @endif
                    </label>
                </li>
            @endforeach
        </ul>
    </fieldset>
@else
    <x-ui.select
        :name="$name"
        :label="$label"
        :value="$chosen"
        :hint="$hint"
        :placeholder="__('editor.services_picker.none')"
        :options="collect($services)->map(fn (\App\Modules\Catalog\DTOs\ServiceCard $service): string => $service->name)->all()"
        data-service-picker
        class="aria-invalid:border-red-400"
    />
@endif
