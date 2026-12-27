{{--
    Field label. <x-ui.label for="email" :required="true">Email</x-ui.label>
    The first letter is capitalised, so English labels can reuse the lower-case
    validation attribute names ("email address") that read well inside messages.
--}}
@props([
    'for' => null,
    'required' => false,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class('text-sm font-medium text-stone-800 first-letter:uppercase') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-red-600" aria-hidden="true">*</span>
    @endif
</label>
