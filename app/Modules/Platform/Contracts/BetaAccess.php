<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\DTOs\SignUpPage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Who may sign up during the private beta (P2-16, config beta.mode). Sign-up
 * (App\Actions\Fortify\CreateNewUser) asks it for the invite code's rules and lets it take
 * one use of the code; the sign-up page asks it what to show.
 */
interface BetaAccess
{
    /**
     * Whether anyone may sign up without a code or a place on the waitlist.
     */
    public function isOpen(): bool;

    /**
     * The account form, with or without the invite code field, or the waitlist form.
     */
    public function signUpPage(Request $request): SignUpPage;

    /**
     * The sign-up rules for the invite code (none in open mode).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array;

    /**
     * Takes one use of the invite code. Call it inside the transaction that creates the
     * account: the invite row is locked and counted there, so two sign-ups racing for the
     * last use cannot both get it, and a failed sign-up gives the use back.
     *
     * Returns whether the new account joins the beta (false in open mode).
     *
     * @throws ValidationException invite_code: missing, unknown, expired or used up
     */
    public function admit(?string $inviteCode): bool;
}
