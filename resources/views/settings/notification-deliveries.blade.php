{{--
    Settings → Notifications → Delivery log (P3-10): every alert, newest first, with
    its event, channel, status, attempts and sanitized error, filtered by status, event
    and channel (GET). The owner may send a failed alert again ($canManage). One card
    per alert on phones, a table from md up.
--}}
@php
    $channelName = static function (\App\Modules\Notifications\Models\NotificationChannel $channel): string {
        $detail = $channel->type === \App\Modules\Notifications\Enums\ChannelType::Telegram
            ? $channel->chatName()
            : ($channel->address ?? $channel->user?->email);

        return $detail !== null ? $channel->type->label().' · '.$detail : $channel->type->label();
    };
    $hasFilters = array_filter($filters) !== [];
@endphp

<x-layouts::app help="alerts"
    :title="__('notifications.deliveries.title')"
    :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('notifications.settings.title'), 'url' => route('settings.notifications')], ['label' => __('notifications.deliveries.title')]]"
>
    <p class="max-w-2xl text-sm text-stone-600">{{ __('notifications.deliveries.intro') }}</p>

    @if (! $hasDeliveries)
        <x-ui.empty-state icon="bell" :title="__('notifications.deliveries.empty_title')" :description="__('notifications.deliveries.empty_body')" />
    @else
        <form method="GET" action="{{ route('settings.notifications.deliveries') }}" class="grid gap-3 sm:grid-cols-[repeat(3,minmax(0,1fr))_auto] sm:items-end" aria-label="{{ __('notifications.deliveries.filters') }}" data-deliveries="filters">
            <x-ui.select
                name="status"
                :label="__('notifications.deliveries.status')"
                :placeholder="__('notifications.deliveries.any')"
                :options="collect($statuses)->mapWithKeys(static fn ($status): array => [$status->value => $status->label()])->all()"
                :value="$filters['status']"
            />
            <x-ui.select
                name="event"
                :label="__('notifications.deliveries.event')"
                :placeholder="__('notifications.deliveries.any')"
                :options="collect($events)->mapWithKeys(static fn ($event): array => [$event->value => $event->label()])->all()"
                :value="$filters['event']"
            />
            <x-ui.select
                name="channel"
                :label="__('notifications.deliveries.channel')"
                :placeholder="__('notifications.deliveries.any')"
                :options="$channels->mapWithKeys(static fn ($channel): array => [$channel->id => $channelName($channel)])->all()"
                :value="$filters['channel']"
            />
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">{{ __('notifications.deliveries.apply') }}</x-ui.button>
                @if ($hasFilters)
                    <x-ui.button :href="route('settings.notifications.deliveries')" variant="ghost">{{ __('notifications.deliveries.reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        @if ($deliveries->isEmpty())
            <p class="text-sm text-stone-500">{{ __('notifications.deliveries.no_match') }}</p>
        @else
            <ul class="flex flex-col gap-3 md:hidden" aria-label="{{ __('notifications.deliveries.caption') }}" data-deliveries="cards">
                @foreach ($deliveries as $delivery)
                    <li class="flex flex-col gap-2 rounded-xl border border-stone-200 bg-white p-4 shadow-xs" data-delivery="{{ $delivery->status->value }}">
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-medium text-stone-900">{{ $delivery->event->label() }}</span>
                            <x-ui.badge :color="$delivery->status->color()" class="shrink-0">{{ $delivery->status->label() }}</x-ui.badge>
                        </div>
                        <p class="text-sm text-stone-600" dir="auto">{{ $channelName($delivery->channel) }}</p>
                        <p class="text-xs text-stone-500">
                            <time datetime="{{ $delivery->created_at?->toIso8601String() }}">{{ $format->dateTime($delivery->created_at ?? now()) }}</time>
                            · {{ __('notifications.deliveries.attempts_count', ['count' => $format->number($delivery->attempts)]) }}
                        </p>
                        @if ($delivery->last_error !== null)
                            <p class="text-xs break-words text-stone-600" dir="ltr">{{ \App\Modules\Notifications\Services\DeliveryError::sanitize($delivery->last_error) }}</p>
                        @endif
                        @if ($canManage && $delivery->status === \App\Modules\Notifications\Enums\DeliveryStatus::Failed)
                            <form method="POST" action="{{ route('settings.notifications.deliveries.retry', $delivery) }}">
                                @csrf
                                <x-ui.button type="submit" variant="secondary" size="sm" icon="arrow-path">{{ __('notifications.deliveries.retry') }}</x-ui.button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="hidden md:block" data-deliveries="table">
                <x-ui.table :caption="__('notifications.deliveries.caption')">
                    <x-slot:head>
                        <x-ui.table.th>{{ __('notifications.deliveries.time') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('notifications.deliveries.event') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('notifications.deliveries.channel') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('notifications.deliveries.status') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('notifications.deliveries.attempts') }}</x-ui.table.th>
                        <x-ui.table.th>{{ __('notifications.deliveries.error') }}</x-ui.table.th>
                        @if ($canManage)
                            <x-ui.table.th><span class="sr-only">{{ __('notifications.deliveries.retry') }}</span></x-ui.table.th>
                        @endif
                    </x-slot:head>

                    @foreach ($deliveries as $delivery)
                        <tr data-delivery="{{ $delivery->status->value }}">
                            <x-ui.table.td class="whitespace-nowrap text-stone-500">
                                <time datetime="{{ $delivery->created_at?->toIso8601String() }}">{{ $format->dateTime($delivery->created_at ?? now()) }}</time>
                            </x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap">{{ $delivery->event->label() }}</x-ui.table.td>
                            <x-ui.table.td class="max-w-56"><span class="block truncate" dir="auto">{{ $channelName($delivery->channel) }}</span></x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap"><x-ui.badge :color="$delivery->status->color()">{{ $delivery->status->label() }}</x-ui.badge></x-ui.table.td>
                            <x-ui.table.td class="whitespace-nowrap">{{ $format->number($delivery->attempts) }}</x-ui.table.td>
                            <x-ui.table.td class="max-w-80">
                                @if ($delivery->last_error !== null)
                                    <span class="line-clamp-2 text-xs break-words text-stone-600" dir="ltr" title="{{ \App\Modules\Notifications\Services\DeliveryError::sanitize($delivery->last_error) }}">{{ \App\Modules\Notifications\Services\DeliveryError::sanitize($delivery->last_error) }}</span>
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </x-ui.table.td>
                            @if ($canManage)
                                <x-ui.table.td class="whitespace-nowrap text-end">
                                    @if ($delivery->status === \App\Modules\Notifications\Enums\DeliveryStatus::Failed)
                                        <form method="POST" action="{{ route('settings.notifications.deliveries.retry', $delivery) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="secondary" size="sm" icon="arrow-path">{{ __('notifications.deliveries.retry') }}</x-ui.button>
                                        </form>
                                    @endif
                                </x-ui.table.td>
                            @endif
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>

            {{ $deliveries->links() }}
        @endif
    @endif
</x-layouts::app>
