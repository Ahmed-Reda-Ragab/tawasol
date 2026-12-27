{{--
    <x-ui.button>Save</x-ui.button>                          type="button" unless given
    <x-ui.button type="submit" variant="primary">Save</x-ui.button>
    <x-ui.button href="/websites/create" icon="plus">New website</x-ui.button>   renders <a>
    Variants: primary · secondary · danger · ghost. Sizes: sm · md.
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-brand-600 text-white shadow-xs hover:bg-brand-700 focus-visible:outline-brand-600',
        'secondary' => 'border border-stone-300 bg-white text-stone-700 shadow-xs hover:bg-stone-50 focus-visible:outline-brand-600',
        'danger' => 'bg-red-600 text-white shadow-xs hover:bg-red-700 focus-visible:outline-red-600',
        'ghost' => 'text-stone-700 hover:bg-stone-100 focus-visible:outline-brand-600',
        default => throw new InvalidArgumentException("Unknown button variant [{$variant}]."),
    };

    $sizeClasses = match ($size) {
        'sm' => 'gap-1.5 px-3 py-1.5 text-sm',
        'md' => 'gap-2 px-4 py-2 text-sm',
        default => throw new InvalidArgumentException("Unknown button size [{$size}]."),
    };

    $classes = "inline-flex items-center justify-center rounded-lg font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 {$variantClasses} {$sizeClasses}";
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </button>
@endif
