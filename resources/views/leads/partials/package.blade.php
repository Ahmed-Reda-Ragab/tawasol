{{--
    The package a lead asked for, with the prices of that day (S25).
    $package: RequestedPackage · $format: LocalizedFormatter
--}}
@php
    $price = $package->price($format);
    $total = $package->total($format);
@endphp

<dl class="flex flex-col gap-2 text-sm" data-lead="package">
    <div class="flex items-baseline justify-between gap-3">
        <dt class="min-w-0 font-medium text-stone-900" dir="auto">{{ $package->name }}</dt>
        @if ($price !== null)
            <dd class="shrink-0 text-stone-900">{{ $price }}</dd>
        @endif
    </div>
    @foreach ($package->addons as $addon)
        <div class="flex items-baseline justify-between gap-3 text-stone-600">
            <dt class="min-w-0" dir="auto">{{ $addon['name'] }}</dt>
            <dd class="shrink-0"><bdi>+{{ $format->money($addon['amount'], $package->currency) }}</bdi></dd>
        </div>
    @endforeach
    @if ($total !== null)
        <div class="flex items-baseline justify-between gap-3 border-t border-stone-200 pt-2 font-semibold text-stone-900">
            <dt>{{ __('crm.package.total') }}</dt>
            <dd class="shrink-0">{{ $total }}</dd>
        </div>
    @endif
</dl>
<p class="mt-3 text-xs text-stone-500">{{ __('crm.package.hint') }}</p>
