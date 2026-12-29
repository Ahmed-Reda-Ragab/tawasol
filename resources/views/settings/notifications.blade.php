{{--
    Settings → Notifications (P1-16 – P1-18). First the Telegram card: connect with a
    one-time t.me link (the page polls until the chat is connected), the connected chat,
    "hide contact details", the test message and Disconnect, or why alerts stopped.
    Then the alerts table: one row per event, one switch per channel (a dash where the
    channel cannot carry the event), with a link to the delivery log (P3-10). Only the
    owner may change anything ($canManage); other members see the settings read-only.
--}}
@php
    $isConnected = $telegram?->isConnectedTelegram() ?? false;
    $isStopped = $telegram !== null && ! $isConnected && $telegram->address !== null;
    $hasTelegramColumn = $channels->contains(static fn ($channel): bool => $channel->type === \App\Modules\Notifications\Enums\ChannelType::Telegram);
@endphp

<x-layouts::app help="alerts" :title="__('notifications.settings.title')" :breadcrumbs="[['label' => __('nav.settings')], ['label' => __('notifications.settings.title')]]">
    @include('partials.settings-nav')

    <x-ui.card :title="__('notifications.settings.telegram.title')" :description="__('notifications.settings.telegram.intro')" data-telegram="{{ $isConnected ? 'connected' : ($isStopped ? 'stopped' : 'not-connected') }}">
        <x-slot:actions>
            @if ($isConnected)
                <x-ui.badge color="green">{{ __('notifications.settings.telegram.status.connected') }}</x-ui.badge>
            @elseif ($isStopped)
                <x-ui.badge color="amber">{{ __('notifications.settings.telegram.status.stopped') }}</x-ui.badge>
            @else
                <x-ui.badge>{{ __('notifications.settings.telegram.status.not_connected') }}</x-ui.badge>
            @endif
        </x-slot:actions>

        @if (! $telegramAvailable)
            <p class="text-sm text-stone-600">{{ __('notifications.settings.telegram.unavailable') }}</p>
        @elseif (is_string($telegramLink))
            <div
                x-data="telegramLink({
                    statusUrl: @js(route('settings.notifications.telegram.show')),
                    connectedAt: @js($telegram?->verified_at?->toIso8601String()),
                    expiresInSeconds: @js(\App\Modules\Notifications\Models\NotificationConnectionToken::TTL_MINUTES * 60),
                })"
                class="flex flex-col gap-4"
                data-telegram-link
            >
                <div class="flex flex-col gap-1">
                    <h3 class="text-sm font-semibold text-stone-900">{{ __('notifications.settings.telegram.link_title') }}</h3>
                    <p class="text-sm text-stone-600">{{ __('notifications.settings.telegram.link_intro') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button :href="$telegramLink" target="_blank" rel="noopener noreferrer" icon="chat">{{ __('notifications.settings.telegram.open') }}</x-ui.button>
                    <x-ui.button variant="secondary" icon="document-duplicate" x-on:click="copy(@js($telegramLink))">
                        <span x-show="! copied">{{ __('notifications.settings.telegram.copy') }}</span>
                        <span x-show="copied" x-cloak role="status">{{ __('notifications.settings.telegram.copied') }}</span>
                    </x-ui.button>
                </div>

                <p dir="ltr" class="rounded-lg bg-stone-100 px-3 py-2 font-mono text-xs break-all text-stone-700 select-all">{{ $telegramLink }}</p>

                <div class="flex flex-col gap-1 text-sm text-stone-500">
                    <p>{{ __('notifications.settings.telegram.link_expiry', ['minutes' => \App\Modules\Notifications\Models\NotificationConnectionToken::TTL_MINUTES]) }}</p>
                    <p x-show="waiting" role="status" class="flex items-center gap-2">
                        <x-ui.icon name="arrow-path" class="size-4 motion-safe:animate-spin" />
                        {{ __('notifications.settings.telegram.waiting') }}
                    </p>
                </div>
            </div>
        @elseif ($isConnected)
            <div class="flex flex-col gap-5">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-stone-500">{{ __('notifications.settings.telegram.chat') }}</dt>
                        <dd class="break-words text-stone-900" dir="auto">{{ $telegram->chatName() ?? __('notifications.channels.telegram') }}</dd>
                    </div>
                    @if ($telegram->verified_at !== null)
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-stone-500">{{ __('notifications.settings.telegram.since') }}</dt>
                            <dd class="text-stone-900">
                                <time datetime="{{ $telegram->verified_at->toIso8601String() }}">{{ $format->dateTime($telegram->verified_at) }}</time>
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($canManage)
                    <form method="POST" action="{{ route('settings.notifications.telegram.update', $telegram) }}" class="flex flex-wrap items-end justify-between gap-3 border-t border-stone-100 pt-4">
                        @csrf
                        @method('PATCH')

                        <x-ui.checkbox
                            name="hide_contact_details"
                            :label="__('notifications.settings.telegram.hide_contact_details')"
                            :hint="__('notifications.settings.telegram.hide_contact_details_hint')"
                            :checked="$telegram->hidesContactDetails()"
                        />
                        <x-ui.button type="submit" variant="secondary" size="sm">{{ __('notifications.settings.telegram.save_options') }}</x-ui.button>
                    </form>
                @elseif ($telegram->hidesContactDetails())
                    <p class="text-sm text-stone-600">{{ __('notifications.settings.telegram.hide_contact_details_hint') }}</p>
                @endif
            </div>
        @elseif ($isStopped)
            <div class="flex flex-col gap-2 text-sm">
                <p class="flex items-start gap-2 text-amber-800">
                    <x-ui.icon name="warning" class="size-5 shrink-0" />
                    <span>{{ $telegram->disabled_reason?->explanation() ?? __('notifications.settings.telegram.status.stopped') }}</span>
                </p>
                @if ($telegram->disabled_at !== null)
                    <p class="text-stone-500">{{ __('notifications.settings.telegram.stopped_since', ['date' => $format->dateTime($telegram->disabled_at)]) }}</p>
                @endif
                <p class="text-stone-600">{{ __('notifications.settings.telegram.reconnect_hint') }}</p>
            </div>
        @else
            <p class="text-sm text-stone-600">{{ __('notifications.settings.telegram.not_connected') }}</p>
        @endif

        @if ($telegramAvailable && $canManage && ! is_string($telegramLink))
            <x-slot:footer>
                @if ($isConnected || $isStopped)
                    <x-ui.button variant="ghost" x-on:click="$dispatch('open-modal', 'disconnect-telegram')">{{ __('notifications.settings.telegram.disconnect') }}</x-ui.button>
                @endif

                @if ($isConnected)
                    <form method="POST" action="{{ route('settings.notifications.telegram.test', $telegram) }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" icon="chat">{{ __('notifications.settings.telegram.send_test') }}</x-ui.button>
                    </form>
                @else
                    <form method="POST" action="{{ route('settings.notifications.telegram.store') }}">
                        @csrf
                        <x-ui.button type="submit" icon="chat">{{ $isStopped ? __('notifications.settings.telegram.reconnect') : __('notifications.settings.telegram.connect') }}</x-ui.button>
                    </form>
                @endif
            </x-slot:footer>
        @endif
    </x-ui.card>

    @if ($canManage && $telegram !== null && ($isConnected || $isStopped))
        <x-ui.modal name="disconnect-telegram" :title="__('notifications.settings.telegram.disconnect_title')">
            <p>{{ __('notifications.settings.telegram.disconnect_body') }}</p>

            <form id="disconnect-telegram-form" method="POST" action="{{ route('settings.notifications.telegram.destroy', $telegram) }}">
                @csrf
                @method('DELETE')
            </form>

            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'disconnect-telegram')">{{ __('notifications.settings.telegram.cancel') }}</x-ui.button>
                <x-ui.button variant="danger" type="submit" form="disconnect-telegram-form">{{ __('notifications.settings.telegram.disconnect') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif

    <form method="POST" action="{{ route('settings.notifications.update') }}">
        @csrf
        @method('PUT')

        @foreach ($channels as $channel)
            <input type="hidden" name="channels[]" value="{{ $channel->id }}">
        @endforeach
        @foreach ($events as $event)
            <input type="hidden" name="events_shown[]" value="{{ $event->value }}">
        @endforeach

        <x-ui.card :title="__('notifications.settings.alerts.title')" :description="__('notifications.settings.alerts.intro')">
            <x-slot:actions>
                <x-ui.button :href="route('settings.notifications.deliveries')" variant="secondary" size="sm" icon="list-bullet" data-alerts="delivery-log">{{ __('notifications.deliveries.open') }}</x-ui.button>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-alerts>
                    <thead>
                        <tr class="border-b border-stone-200">
                            <th scope="col" class="pb-3 pe-4 text-start font-medium text-stone-500">{{ __('notifications.settings.alerts.event') }}</th>
                            @foreach ($channels as $channel)
                                <th scope="col" class="px-4 pb-3 text-center align-bottom font-medium text-stone-900">
                                    <span class="flex flex-col items-center gap-0.5">
                                        {{ $channel->type->label() }}
                                        @if ($channel->type === \App\Modules\Notifications\Enums\ChannelType::Mail)
                                            <bdi dir="ltr" class="text-xs font-normal break-all text-stone-500">{{ $channel->address ?? $channel->user?->email }}</bdi>
                                        @else
                                            <span dir="auto" class="text-xs font-normal text-stone-500">{{ $channel->chatName() }}</span>
                                        @endif
                                        @if (! $channel->enabled)
                                            <x-ui.badge color="amber">{{ __('notifications.settings.alerts.stopped') }}</x-ui.badge>
                                        @endif
                                    </span>
                                </th>
                            @endforeach
                            @if (! $hasTelegramColumn && $telegramAvailable)
                                <th scope="col" class="px-4 pb-3 text-center align-bottom font-medium text-stone-900">{{ __('notifications.channels.telegram') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($events as $event)
                            <tr>
                                <th scope="row" class="py-3 pe-4 text-start font-normal">
                                    <span class="block font-medium text-stone-900">{{ $event->label() }}</span>
                                    <span class="block text-stone-500">{{ $event->hint() }}</span>
                                </th>
                                @foreach ($channels as $channel)
                                    <td class="px-4 py-3 text-center">
                                        @if (! $event->allowsChannel($channel->type))
                                            <span class="text-stone-400" aria-hidden="true">—</span>
                                            <span class="sr-only">{{ __('notifications.settings.alerts.not_available', ['event' => $event->label(), 'channel' => $channel->type->label()]) }}</span>
                                        @else
                                        <input
                                            type="checkbox"
                                            name="events[{{ $channel->id }}][]"
                                            value="{{ $event->value }}"
                                            aria-label="{{ __('notifications.settings.alerts.turned_on', ['event' => $event->label(), 'channel' => $channel->type->label()]) }}"
                                            @checked($channel->eventIsOn($event))
                                            @disabled(! $canManage)
                                            class="size-4 rounded border-stone-300 text-brand-600 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                        >
                                        @endif
                                    </td>
                                @endforeach
                                @if (! $hasTelegramColumn && $telegramAvailable)
                                    <td class="px-4 py-3 text-center text-stone-500">{{ __('notifications.settings.telegram.status.not_connected') }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-slot:footer>
                @if ($canManage)
                    <x-ui.button type="submit">{{ __('notifications.settings.alerts.save') }}</x-ui.button>
                @else
                    <p class="me-auto text-sm text-stone-500">{{ __('notifications.settings.alerts.read_only') }}</p>
                @endif
            </x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts::app>
