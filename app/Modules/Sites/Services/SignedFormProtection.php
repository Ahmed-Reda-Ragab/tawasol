<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Crm\DTOs\IntakeSubmission;
use App\Modules\Sites\Contracts\FormProtection;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\FormScreening;
use App\Modules\Sites\Enums\FormTokenCheck;
use App\Modules\Sites\Enums\TurnstileVerdict;
use Illuminate\Http\Request;

/**
 * Signs the form with FormTokens under a scope no website id can equal, and decides like
 * ReceiveSiteForm does.
 */
final class SignedFormProtection implements FormProtection
{
    private const string SCOPE = 'tawasol';

    public function __construct(
        private readonly FormTokens $tokens,
        private readonly Turnstile $turnstile,
    ) {}

    public function inputs(string $form): array
    {
        return [
            'token_name' => FormSchema::TOKEN_INPUT,
            'token' => $this->tokens->issue(self::SCOPE, $form),
            'honeypot' => FormSchema::HONEYPOT_INPUT,
            'site_key' => $this->turnstile->siteKey(),
            'script' => Turnstile::SCRIPT,
            'origin' => Turnstile::ORIGIN,
            'response_name' => Turnstile::RESPONSE_INPUT,
        ];
    }

    public function screen(string $form, Request $request): FormScreening
    {
        $token = $this->tokens->check($request->input(FormSchema::TOKEN_INPUT), self::SCOPE, $form);

        if ($token === FormTokenCheck::Invalid || $token === FormTokenCheck::Expired) {
            return new FormScreening((string) __('forms.errors.expired'), IntakeSubmission::CLEAN);
        }

        if (filled($request->input(FormSchema::HONEYPOT_INPUT))) {
            return new FormScreening(null, IntakeSubmission::SPAM, IntakeSubmission::REASON_HONEYPOT);
        }

        if ($token === FormTokenCheck::TooFast) {
            return new FormScreening(null, IntakeSubmission::SPAM, IntakeSubmission::REASON_TOO_FAST);
        }

        return match ($this->turnstile->verify($request->input(Turnstile::RESPONSE_INPUT), $request->ip())) {
            TurnstileVerdict::Failed => new FormScreening((string) __('forms.errors.challenge'), IntakeSubmission::CLEAN),
            TurnstileVerdict::Unavailable => new FormScreening(null, IntakeSubmission::SUSPECT),
            default => new FormScreening(null, IntakeSubmission::CLEAN),
        };
    }
}
