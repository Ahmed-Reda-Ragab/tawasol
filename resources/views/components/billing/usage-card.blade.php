{{--
    "Plan and usage" (S16-05): the plan the workspace is on, its status, and a meter for each
    limit that grows with use (websites, published websites, storage). Amber near a limit,
    red at it. $usage comes from the Billing module's view composer (BillingViews::usage()).

    <x-billing.usage-card />                  with a link to the billing page
    <x-billing.usage-card :manage="false" />  on the billing page itself
--}}
@props([
    'manage' => true,
])

@if ($usage)
    <x-ui.card :title="__('billing.meters.title')" data-usage-card {{ $attributes }}>
        <x-slot:actions>
            <span class="text-sm font-medium text-stone-900">{{ $usage['planName'] }}</span>
            @if ($usage['statusLabel'])
                <x-ui.badge :color="$usage['statusColor'] ?? 'stone'">{{ $usage['statusLabel'] }}</x-ui.badge>
            @endif
        </x-slot:actions>

        <div class="flex flex-col gap-5">
            <ul class="grid gap-5 sm:grid-cols-3">
                @foreach ($usage['meters'] as $meter)
                    @php
                        $barColor = match ($meter['level']) {
                            'full' => 'bg-red-600',
                            'warning' => 'bg-amber-500',
                            default => 'bg-brand-600',
                        };
                        $labelId = 'meter-'.str_replace('.', '-', $meter['key']);
                    @endphp
                    <li class="flex flex-col gap-2" data-meter="{{ $meter['key'] }}">
                        <div class="flex items-baseline justify-between gap-2 text-sm">
                            <span id="{{ $labelId }}" class="font-medium text-stone-700">{{ $meter['label'] }}</span>
                            <span class="text-stone-600">{{ $meter['text'] }}</span>
                        </div>
                        @if ($meter['percent'] !== null)
                            <div
                                role="progressbar"
                                aria-labelledby="{{ $labelId }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $meter['percent'] }}"
                                aria-valuetext="{{ $meter['text'] }}"
                                class="h-2 w-full overflow-hidden rounded-full bg-stone-200"
                            >
                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $meter['percent'] }}%"></div>
                            </div>
                        @endif
                        @if ($meter['level'] === 'full')
                            <p class="text-xs text-red-700">{{ __('billing.meters.full') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($usage['endsAt'] || $manage)
                <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-stone-600">
                    @if ($usage['endsAt'])
                        <span>{{ __('billing.meters.ends', ['date' => $usage['endsAt']]) }}</span>
                    @else
                        <span></span>
                    @endif
                    @if ($manage)
                        <x-ui.button :href="route('billing.index')" variant="secondary" size="sm">{{ __('billing.meters.manage') }}</x-ui.button>
                    @endif
                </div>
            @endif
        </div>
    </x-ui.card>
@endif
