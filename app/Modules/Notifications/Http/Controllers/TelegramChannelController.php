<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\DisconnectTelegram;
use App\Modules\Notifications\Actions\UpdateTelegramOptions;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Http\Requests\UpdateTelegramOptionsRequest;
use App\Modules\Notifications\Models\NotificationChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A connected Telegram channel (P1-16, P1-17): update saves its options
 * ("hide contact details"), destroy disconnects it. Another workspace's
 * channel, or one that is not Telegram, is not found.
 */
class TelegramChannelController extends Controller
{
    public function update(UpdateTelegramOptionsRequest $request, NotificationChannel $channel, UpdateTelegramOptions $options): RedirectResponse
    {
        abort_unless($channel->type === ChannelType::Telegram, 404);
        Gate::authorize('update', $channel);

        $options->handle($channel, $request->hidesContactDetails());

        return to_route('settings.notifications')->with('status', __('notifications.settings.telegram.options_saved'));
    }

    public function destroy(NotificationChannel $channel, DisconnectTelegram $disconnect): RedirectResponse
    {
        abort_unless($channel->type === ChannelType::Telegram, 404);
        Gate::authorize('delete', $channel);

        $disconnect->handle($channel);

        return to_route('settings.notifications')->with('status', __('notifications.settings.telegram.disconnected'));
    }
}
