{{-- Field label. <x-ui.label for="email" :required="true">Email</x-ui.label> --}}
@props([
    'for' => null,
    'required' => false,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class('text-sm font-medium text-stone-800') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-red-600" aria-hidden="true">*</span>
    @endif
</label>
