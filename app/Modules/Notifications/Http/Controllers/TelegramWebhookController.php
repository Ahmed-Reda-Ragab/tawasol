<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\HandleTelegramUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Telegram's webhook (P1-16, plan §8.4, §8.7): stateless, outside sign-in and
 * CSRF (routes/webhooks.php). Only Telegram knows the secret it sends in the
 * X-Telegram-Bot-Api-Secret-Token header (telegram:set-webhook registers it);
 * it is compared in constant time. Without a configured secret the route does
 * not exist (404); with a wrong or missing header it is forbidden (403).
 *
 * The bot's answer is returned in the response (Telegram sends it), so this
 * request never calls the Bot API. An update that fails is reported and still
 * acknowledged, so one bad update never blocks the ones after it.
 */
class TelegramWebhookController extends Controller
{
    public const string SECRET_HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    public function __invoke(Request $request, HandleTelegramUpdate $updates): JsonResponse|Response
    {
        $secret = trim((string) config('services.telegram.webhook_secret'));

        abort_if($secret === '', 404);
        abort_unless(hash_equals($secret, (string) $request->header(self::SECRET_HEADER)), 403);

        try {
            $reply = $updates->handle($request->json()->all());
        } catch (Throwable $exception) {
            report($exception);

            return response()->noContent();
        }

        return $reply !== null ? response()->json($reply->toWebhookResponse()) : response()->noContent();
    }
}
