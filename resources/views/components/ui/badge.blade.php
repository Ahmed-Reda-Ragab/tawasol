{{--
    Small status label. <x-ui.badge color="green">{{ __('websites.status.published') }}</x-ui.badge>
    Colors: stone (default) · brand · green · amber · red · blue · violet
--}}
@props([
    'color' => 'stone',
])

@php
    $colorClasses = match ($color) {
        'stone' => 'bg-stone-100 text-stone-700 ring-stone-200',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'red' => 'bg-red-50 text-red-700 ring-red-200',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        default => throw new InvalidArgumentException("Unknown badge color [{$color}]."),
    };
@endphp

<span {{ $attributes->class("inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {$colorClasses}") }}>
    {{ $slot }}
</span>
