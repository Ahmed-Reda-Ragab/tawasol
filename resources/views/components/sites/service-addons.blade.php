{{--
    The add-ons of the services a form offers (S25), under its service menu: a group of
    checkboxes per service that has any, shown by the script only while that service is
    chosen. Without JavaScript every group shows under its service's name, and the endpoint
    keeps only those of the chosen service. Read live from the catalog, like the prices.

    <x-sites.service-addons :field="$service" :locale="$locale" :chosen="[ids]" :styles="$styles" />
--}}
@props([
    'field',
    'locale',
    'chosen' => [],
    'styles' => [],
])

@php
    $services = array_filter(
        app(\App\Modules\Catalog\Contracts\ServiceCatalog::class)->active($locale, array_map(static fn ($option): string => $option->value, $field->options)),
        static fn ($service): bool => $service->addons !== [],
    );
    $chosen = is_array($chosen) ? $chosen : [];
@endphp

@foreach ($services as $service)
    <fieldset class="flex min-w-0 basis-full flex-col gap-2 sm:col-span-2" data-depends-on="{{ $field->key }}" data-depends-value="{{ $service->id }}" data-depends-optional>
        <legend class="mb-2 {{ $styles['label'] ?? '' }}"><span dir="auto">{{ __('forms.addons_for', ['service' => $service->name], $locale->value) }}</span></legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($service->addons as $addon)
                <label class="{{ $styles['choice'] ?? '' }}">
                    <input type="checkbox" name="{{ \App\Modules\Sites\DTOs\Forms\FormSchema::ADDONS_INPUT }}[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $chosen, true)) class="size-4 shrink-0 accent-primary">
                    <span><span dir="auto">{{ $addon->name }}</span> <bdi class="text-muted">+{{ $addon->price }}</bdi></span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endforeach
