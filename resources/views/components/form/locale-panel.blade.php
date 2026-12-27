{{--
    Fields for one language inside <x-form.locale-tabs>. Sets lang and dir so Arabic
    text types right-to-left even on an English dashboard, and the reverse.
--}}
@props([
    'locale',
])

@php($locale = $locale instanceof \App\Enums\Locale ? $locale : \App\Enums\Locale::from($locale))

<div
    lang="{{ $locale->value }}"
    dir="{{ $locale->direction() }}"
    x-cloak
    x-show="isActive(@js($locale->value))"
    x-bind:role="tabbed ? 'tabpanel' : null"
    x-bind:tabindex="tabbed ? 0 : null"
    x-bind:id="tabbed ? $id('panel', @js($locale->value)) : null"
    x-bind:aria-labelledby="tabbed ? $id('tab', @js($locale->value)) : null"
    {{ $attributes->class('flex flex-col gap-4 focus-visible:outline-none') }}
>
    {{ $slot }}
</div>
