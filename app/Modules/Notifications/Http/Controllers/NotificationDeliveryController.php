<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Settings → Notifications → Delivery log (P3-10): every alert of the workspace,
 * newest first, with its status, attempts and sanitized error, filtered by status,
 * event and channel (a value that is not one of them is ignored). Every member sees
 * it; only the owner may send a failed alert again (NotificationDeliveryRetryController).
 */
class NotificationDeliveryController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', NotificationChannel::class);

        $channels = NotificationChannel::query()->with('user')->orderBy('created_at')->orderBy('id')->get();

        $status = $request->query('status');
        $status = is_string($status) ? DeliveryStatus::tryFrom($status) : null;
        $event = $request->query('event');
        $event = is_string($event) ? NotificationEvent::tryFrom($event) : null;
        $channelId = $request->query('channel');
        $channelId = is_string($channelId) && $channels->contains('id', $channelId) ? $channelId : null;

        $deliveries = NotificationDelivery::query()
            ->with('channel.user')
            ->when($status !== null, static fn ($query) => $query->where('status', $status))
            ->when($event !== null, static fn ($query) => $query->where('event', $event))
            ->when($channelId !== null, static fn ($query) => $query->where('channel_id', $channelId))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('settings.notification-deliveries', [
            'deliveries' => $deliveries,
            'channels' => $channels,
            'statuses' => DeliveryStatus::cases(),
            'events' => NotificationEvent::cases(),
            'filters' => ['status' => $status?->value, 'event' => $event?->value, 'channel' => $channelId],
            'hasDeliveries' => $status === null && $event === null && $channelId === null ? $deliveries->total() > 0 : NotificationDelivery::query()->exists(),
            'canManage' => Gate::allows('create', NotificationChannel::class),
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
