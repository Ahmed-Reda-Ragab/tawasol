<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Models\NotificationDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Sends a failed alert again (P3-10), owner only. The delivery goes back to pending
 * in one conditional update, so pressing twice, or two tabs at once, queue it once;
 * a delivery that is not failed is left alone.
 */
class NotificationDeliveryRetryController extends Controller
{
    public function store(NotificationDelivery $delivery): RedirectResponse
    {
        Gate::authorize('update', $delivery->channel);

        $requeued = NotificationDelivery::query()
            ->whereKey($delivery->id)
            ->where('status', DeliveryStatus::Failed)
            ->update(['status' => DeliveryStatus::Pending, 'attempts' => 0, 'last_error' => null]) === 1;

        if ($requeued) {
            try {
                SendDelivery::dispatch($delivery->id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->back(fallback: route('settings.notifications.deliveries'))
            ->with('status', __($requeued ? 'notifications.deliveries.retried' : 'notifications.deliveries.not_failed'));
    }
}
