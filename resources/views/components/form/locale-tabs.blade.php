{{--
    Language tabs for translatable fields (ADR-001). Put one <x-form.locale-panel> per language inside.

    <x-form.locale-tabs :locales="$website->locales">
        <x-form.locale-panel locale="ar"><x-ui.input name="headline[ar]" … /></x-form.locale-panel>
        <x-form.locale-panel locale="en"><x-ui.input name="headline[en]" … /></x-form.locale-panel>
    </x-form.locale-tabs>

    - $locales: Locale cases or codes; defaults to every supported language.
    - With one language there are no tabs, only its fields.
    - Opens on the first language with a validation error (fields named like "headline[en]")
      and marks every language that has one, so no error hides in an unseen tab.
    - badges: live missing-translation and error counters on each tab (see <x-ui.tabs>);
      missing: code => the count printed on first render.
--}}
@props([
    'locales' => null,
    'label' => null,
    'badges' => false,
    'missing' => [],
])

@php
    $locales = array_map(
        static fn (\App\Enums\Locale|string $locale): \App\Enums\Locale => $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::from($locale),
        $locales ?? \App\Enums\Locale::cases(),
    );

    $errorKeys = ($errors ?? new \Illuminate\Support\ViewErrorBag)->keys();
    $localesWithErrors = array_values(array_filter(
        array_map(static fn (\App\Enums\Locale $locale): string => $locale->value, $locales),
        static fn (string $code): bool => collect($errorKeys)->contains(
            static fn (string $key): bool => str_ends_with($key, '.'.$code) || str_contains($key, '.'.$code.'.'),
        ),
    ));

    $tabs = [];
    foreach ($locales as $locale) {
        $tabs[$locale->value] = $locale->nativeName();
    }
@endphp

@if (count($tabs) > 1)
    <x-ui.tabs
        :tabs="$tabs"
        :active="$localesWithErrors[0] ?? array_key_first($tabs)"
        :flagged="$localesWithErrors"
        :label="$label ?? __('ui.content_language')"
        :badges="$badges"
        :missing="$missing"
        {{ $attributes }}
    >
        {{ $slot }}
    </x-ui.tabs>
@else
    <div x-data="{ tabbed: false, isActive: () => true }" {{ $attributes->class('flex flex-col gap-4') }}>
        {{ $slot }}
    </div>
@endif
