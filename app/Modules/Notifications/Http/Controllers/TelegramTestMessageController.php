<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\SendTelegramTestMessage;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Exceptions\TelegramChatUnavailable;
use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use App\Modules\Notifications\Models\NotificationChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * "Send test message" (P1-16): sends at once and says how it went. A chat that
 * refuses the bot is stopped, and the page then says so.
 */
class TelegramTestMessageController extends Controller
{
    public function store(NotificationChannel $channel, SendTelegramTestMessage $send): RedirectResponse
    {
        abort_unless($channel->type === ChannelType::Telegram, 404);
        Gate::authorize('update', $channel);

        if (! $channel->isConnectedTelegram()) {
            return to_route('settings.notifications')->with('error', __('notifications.settings.telegram.test_not_connected'));
        }

        try {
            $send->handle($channel);
        } catch (TelegramChatUnavailable) {
            return to_route('settings.notifications')->with('error', __('notifications.settings.telegram.test_blocked'));
        } catch (TelegramRequestFailed $exception) {
            Log::channel('ops')->warning('Telegram test message failed.', [
                'channel_id' => $channel->id,
                'workspace_id' => $channel->workspace_id,
                'error' => $exception->getMessage(),
            ]);

            return to_route('settings.notifications')->with('error', __('notifications.settings.telegram.test_failed'));
        }

        return to_route('settings.notifications')->with('status', __('notifications.settings.telegram.test_sent'));
    }
}
