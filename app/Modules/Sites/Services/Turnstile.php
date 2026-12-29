<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Enums\TurnstileVerdict;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare Turnstile on the public forms (P1-11, plan §6.2). It is on when both
 * services.turnstile.site_key and services.turnstile.secret are set: <x-sites.form> then
 * draws the widget, and the endpoint checks the answer it posts (cf-turnstile-response) at
 * the siteverify URL. Without both keys every form works without it.
 */
final class Turnstile
{
    /** The input the widget fills in. */
    public const string RESPONSE_INPUT = 'cf-turnstile-response';

    /** Where the widget's script and frame come from, for the page's CSP. */
    public const string ORIGIN = 'https://challenges.cloudflare.com';

    public const string SCRIPT = self::ORIGIN.'/turnstile/v0/api.js';

    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret'));
    }

    public function siteKey(): ?string
    {
        $key = config('services.turnstile.site_key');

        return $this->enabled() && is_string($key) ? $key : null;
    }

    public function verify(mixed $response, ?string $ip): TurnstileVerdict
    {
        if (! $this->enabled()) {
            return TurnstileVerdict::Off;
        }

        if (! is_string($response) || $response === '' || strlen($response) > 2048) {
            return TurnstileVerdict::Failed;
        }

        try {
            $answer = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 5))
                ->post((string) config('services.turnstile.verify_url'), array_filter([
                    'secret' => config('services.turnstile.secret'),
                    'response' => $response,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException) {
            return TurnstileVerdict::Unavailable;
        }

        if (! $answer->successful() || ! is_bool($answer->json('success'))) {
            return TurnstileVerdict::Unavailable;
        }

        return $answer->json('success') === true ? TurnstileVerdict::Passed : TurnstileVerdict::Failed;
    }
}
