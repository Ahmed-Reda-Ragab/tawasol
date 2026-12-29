<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Gateways\Gateways;
use App\Modules\Billing\Services\WebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

/**
 * Payment gateways' webhooks (S16-04, plan §9.4): stateless, outside sign-in and CSRF
 * (routes/webhooks.php) and rate limited. An unknown gateway, or one that cannot run here
 * (the fake one in production), is not found; a call the gateway does not verify is refused
 * (401); a body it cannot read is a 400. Each event is applied once: a repeat answers 200
 * with "processed": false.
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, Gateways $gateways, WebhookProcessor $processor): JsonResponse
    {
        abort_unless($gateways->has($gateway), 404);

        try {
            $driver = $gateways->get($gateway);
        } catch (RuntimeException) {
            abort(404);
        }

        abort_unless($driver->verifyWebhook($request), 401);

        try {
            $event = $driver->parseEvent($request);
        } catch (InvalidArgumentException) {
            abort(400);
        }

        return response()->json(['received' => true, 'processed' => $processor->process($driver, $event)]);
    }
}
