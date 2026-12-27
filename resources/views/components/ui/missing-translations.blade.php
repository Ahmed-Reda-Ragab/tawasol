{{--
    Amber badges for languages a record has not been written in yet (ADR-008).

    <x-ui.missing-translations :locales="Translations::missing($service, ['name', 'summary'], $locales)" />

    Renders nothing when no language is missing.
--}}
@props([
    'locales' => [],
])

@foreach ($locales as $locale)
    <x-ui.badge color="amber" {{ $attributes }}>
        <x-ui.icon name="warning" class="size-3" />
        {{ __('ui.missing_translation', ['language' => $locale->nativeName()]) }}
    </x-ui.badge>
@endforeach
