{{--
    The workspace's storage (P2-03): used megabytes against the plan's limit, with a meter
    that turns amber near the limit and red when it is reached. A plan without a limit
    shows the usage alone. The plan's other meters come first (Billing's usage card, S16-05).
    Settings\StorageController.
--}}
@php
    $barColor = match ($level) {
        'full' => 'bg-red-600',
        'warning' => 'bg-amber-500',
        default => 'bg-brand-600',
    };
@endphp

<x-layouts::app :title="__('settings.storage.title')" :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('settings.storage.title')]]">
    @include('partials.settings-nav')

    <x-billing.usage-card />

    <x-ui.card :title="__('settings.storage.usage')" :description="__('settings.storage.intro')">
        @if ($percent !== null)
            <x-slot:actions>
                <x-ui.badge :color="match ($level) { 'full' => 'red', 'warning' => 'amber', default => 'stone' }">{{ __('settings.storage.percent', ['percent' => $percent]) }}</x-ui.badge>
            </x-slot:actions>
        @endif

        <div class="flex flex-col gap-3" data-storage-usage>
            <p id="storage-usage-label" class="text-sm text-stone-800">
                @if ($limitMegabytes === null)
                    {{ __('settings.storage.used_unlimited', ['used' => $usedMegabytes]) }}
                @else
                    {{ __('settings.storage.used', ['used' => $usedMegabytes, 'limit' => $limitMegabytes]) }}
                @endif
            </p>

            @if ($percent !== null)
                <div
                    role="progressbar"
                    aria-labelledby="storage-usage-label"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $percent }}"
                    aria-valuetext="{{ __('settings.storage.percent', ['percent' => $percent]) }}"
                    class="h-2.5 w-full overflow-hidden rounded-full bg-stone-200"
                >
                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $percent }}%"></div>
                </div>
            @endif

            @if ($level === 'full')
                <p class="text-sm text-red-700">{{ __('settings.storage.full') }}</p>
            @elseif ($level === 'warning')
                <p class="text-sm text-amber-800">{{ __('settings.storage.warning') }}</p>
            @endif

            <p class="text-sm text-stone-500">{{ __('settings.storage.counted') }}</p>
        </div>
    </x-ui.card>
</x-layouts::app>
