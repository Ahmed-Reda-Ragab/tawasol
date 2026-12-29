<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\EnsureOwnerMailChannel;
use App\Modules\Notifications\Actions\UpdateNotificationPreferences;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Settings → Notifications (P1-16, P1-18): the Telegram connection, and the
 * table of events × channels with their on/off switches. Every member sees
 * it; only the owner may change it (NotificationChannelPolicy).
 */
class NotificationSettingsController extends Controller
{
    public function edit(EnsureOwnerMailChannel $ownerMailChannel, TelegramAvailability $telegram, CurrentWorkspace $current): View
    {
        Gate::authorize('viewAny', NotificationChannel::class);

        $ownerMailChannel->handle();

        $channels = NotificationChannel::query()
            ->with(['user', 'preferences'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $telegramChannel = $channels
            ->where('type', ChannelType::Telegram)
            ->sortByDesc(static fn (NotificationChannel $channel): int => (int) $channel->updated_at?->getTimestamp())
            ->first();

        return view('settings.notifications', [
            'events' => NotificationEvent::cases(),
            'channels' => $channels
                ->filter(static fn (NotificationChannel $channel): bool => $channel->type === ChannelType::Mail || $channel->address !== null)
                ->values(),
            'telegram' => $telegramChannel,
            'telegramAvailable' => $telegram->isAllowedIn($current->require()),
            'telegramLink' => session('telegram_link'),
            'canManage' => Gate::allows('create', NotificationChannel::class),
            'format' => LocalizedFormatter::current(),
        ]);
    }

    public function update(UpdateNotificationPreferencesRequest $request, UpdateNotificationPreferences $preferences): RedirectResponse
    {
        $channels = array_map(
            static fn (string $id): NotificationChannel => NotificationChannel::query()->findOrFail($id),
            $request->channelIds(),
        );

        foreach ($channels as $channel) {
            Gate::authorize('update', $channel);
        }

        foreach ($channels as $channel) {
            $preferences->handle($channel, $request->enabledEvents($channel->id), $request->shownEvents());
        }

        return to_route('settings.notifications')->with('status', __('notifications.settings.alerts.saved'));
    }
}
