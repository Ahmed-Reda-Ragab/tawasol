<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * What Cloudflare Turnstile said about a form's challenge answer (P1-11).
 */
enum TurnstileVerdict: string
{
    /** Turnstile is not configured, so nothing was asked. */
    case Off = 'off';

    case Passed = 'passed';

    /** No answer, or Cloudflare rejected it. */
    case Failed = 'failed';

    /** Cloudflare could not be reached or did not answer clearly. */
    case Unavailable = 'unavailable';
}
