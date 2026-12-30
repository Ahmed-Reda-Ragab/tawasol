<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\BetaAccess;
use App\Modules\Platform\DTOs\SignUpPage;
use App\Modules\Platform\Enums\BetaMode;
use App\Modules\Platform\Models\BetaInvite;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * The private beta's sign-up rules (P2-16), from config beta.mode.
 *
 * An invite code is used up in two steps inside the sign-up transaction: the row is read
 * with a lock (FOR UPDATE on MySQL), so the reason a code fails can be told, then counted
 * with an update that only succeeds while a use is left and the code has not expired. The
 * second step alone keeps used_count from ever passing max_uses, even where the database
 * does not lock rows (SQLite), so two sign-ups racing for the last use never both get it.
 */
final class BetaGate implements BetaAccess
{
    public const string FIELD = 'invite_code';

    public const string QUERY = 'invite';

    public function __construct(
        private readonly InviteCodes $codes,
        private readonly ConnectionInterface $database,
    ) {}

    public function isOpen(): bool
    {
        return BetaMode::configured() === BetaMode::Open;
    }

    public function signUpPage(Request $request): SignUpPage
    {
        $mode = BetaMode::configured();
        $code = $request->query(self::QUERY);
        $code = is_string($code) && trim($code) !== '' ? $this->codes->normalize($code) : null;

        if ($mode === BetaMode::Open) {
            return new SignUpPage(waitlist: false, asksForInvite: false);
        }

        if ($mode === BetaMode::Invite) {
            return new SignUpPage(waitlist: false, asksForInvite: true, inviteCode: $code);
        }

        if ($code === null || ! $request->hasValidSignature()) {
            return new SignUpPage(waitlist: true, asksForInvite: true, notice: $code !== null ? __('beta.waitlist.link_expired') : null);
        }

        $invite = BetaInvite::query()->with('waitlistEntry')->where('code', $code)->first();

        if ($invite === null || ! $invite->isUsable()) {
            return new SignUpPage(waitlist: true, asksForInvite: true, notice: __('beta.waitlist.link_used'));
        }

        return new SignUpPage(
            waitlist: false,
            asksForInvite: true,
            inviteCode: $invite->code,
            fromInviteLink: true,
            name: $invite->waitlistEntry?->name,
            email: $invite->waitlistEntry?->email,
        );
    }

    public function rules(): array
    {
        return BetaMode::configured()->requiresInvite()
            ? [self::FIELD => ['required', 'string', 'max:64']]
            : [];
    }

    public function admit(?string $inviteCode): bool
    {
        if (! BetaMode::configured()->requiresInvite()) {
            return false;
        }

        if ($this->database->transactionLevel() === 0) {
            throw new LogicException('Take an invite inside the transaction that creates the account.');
        }

        $code = $this->codes->normalize((string) $inviteCode);
        $invite = $code === '' ? null : BetaInvite::query()->where('code', $code)->lockForUpdate()->first();

        if ($invite === null) {
            throw $this->refusal('invalid');
        }

        if ($invite->isExpired()) {
            throw $this->refusal('expired');
        }

        if ($invite->isExhausted()) {
            throw $this->refusal('used_up');
        }

        $taken = BetaInvite::query()
            ->whereKey($invite->id)
            ->whereColumn('used_count', '<', 'max_uses')
            ->where(static fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->increment('used_count');

        if ($taken !== 1) {
            throw $this->refusal('used_up');
        }

        return true;
    }

    private function refusal(string $reason): ValidationException
    {
        return ValidationException::withMessages([self::FIELD => __('beta.invite.'.$reason)]);
    }
}
