<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Actions\IssueTelegramLink;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Connecting Telegram (P1-16, plan §8.4): store makes a one-time link and shows
 * it on the settings page; show answers the page's short polling with the
 * workspace's Telegram status, so the page updates once the owner pressed Start.
 */
class TelegramConnectionController extends Controller
{
    /**
     * {connected, connected_at, chat}: connected_at changes with every new connection.
     */
    public function show(): JsonResponse
    {
        Gate::authorize('viewAny', NotificationChannel::class);

        $channel = NotificationChannel::query()
            ->where('type', ChannelType::Telegram)
            ->latest('updated_at')
            ->first();

        return response()->json([
            'connected' => $channel?->isConnectedTelegram() ?? false,
            'connected_at' => $channel?->verified_at?->toIso8601String(),
            'chat' => $channel?->chatName(),
        ]);
    }

    public function store(Request $request, IssueTelegramLink $issue, TelegramAvailability $telegram, CurrentWorkspace $current): RedirectResponse
    {
        Gate::authorize('create', NotificationChannel::class);

        abort_unless($telegram->isAllowedIn($current->require()), 404);

        /** @var User $member */
        $member = $request->user();

        return to_route('settings.notifications')->with('telegram_link', $issue->handle($member));
    }
}
