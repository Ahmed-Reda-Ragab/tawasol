<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\FailedPasswordResetLinkRequestResponse as FortifyResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * An unknown email gets the same answer as a known one, so the reset form
 * cannot be used to find out who has an account. Other failures (throttling)
 * are reported as usual.
 */
final class FailedPasswordResetLinkRequestResponse extends FortifyResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($this->status === Password::INVALID_USER) {
            return app(SuccessfulPasswordResetLinkRequestResponse::class, ['status' => Password::RESET_LINK_SENT])
                ->toResponse($request);
        }

        return parent::toResponse($request);
    }
}
