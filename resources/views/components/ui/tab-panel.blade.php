{{-- One panel of <x-ui.tabs>; `name` matches a key of the parent's $tabs. Hidden until Alpine shows the active one. --}}
@props([
    'name',
])

<div
    role="tabpanel"
    tabindex="0"
    x-cloak
    x-show="isActive(@js((string) $name))"
    x-bind:id="$id('panel', @js((string) $name))"
    x-bind:aria-labelledby="$id('tab', @js((string) $name))"
    {{ $attributes->class('flex flex-col gap-4 focus-visible:outline-none') }}
>
    {{ $slot }}
</div>
