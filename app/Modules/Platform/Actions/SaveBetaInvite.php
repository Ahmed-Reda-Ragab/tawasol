<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Services\AuditTrail;
use App\Modules\Platform\Services\InviteCodes;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Staff create an invite code or change one (P2-16), audited in the same transaction.
 * A new invite without a code gets a made-up one; an existing invite keeps its code, so a
 * link already sent keeps working. The code itself is never written to the audit log.
 */
final class SaveBetaInvite
{
    public function __construct(
        private readonly AuditTrail $audit,
        private readonly InviteCodes $codes,
    ) {}

    /**
     * @param  array{code?: string|null, max_uses: int|string, expires_on?: string|null, note?: string|null}  $input  validated SaveBetaInviteRequest data
     */
    public function handle(BetaInvite $invite, array $input, User $staff): BetaInvite
    {
        return DB::transaction(function () use ($invite, $input, $staff): BetaInvite {
            $creating = ! $invite->exists;

            if ($creating) {
                $code = trim((string) ($input['code'] ?? ''));
                $invite->code = $code === '' ? $this->codes->generate() : $this->codes->normalize($code);
                $invite->creator()->associate($staff);
            }

            $invite->fill([
                'max_uses' => (int) $input['max_uses'],
                'expires_at' => filled($input['expires_on'] ?? null) ? CarbonImmutable::parse((string) $input['expires_on'])->endOfDay() : null,
                'note' => filled($input['note'] ?? null) ? trim((string) $input['note']) : null,
            ]);

            $changes = $creating ? [] : array_keys($invite->getDirty());
            $invite->save();

            if ($creating || $changes !== []) {
                $this->audit->record($staff, $creating ? 'beta_invite.created' : 'beta_invite.updated', AuditTrail::BETA_INVITE, $invite->id, null, [
                    'max_uses' => $invite->max_uses,
                    'expires_at' => $invite->expires_at?->toIso8601String(),
                    'changed' => $creating ? null : implode(',', $changes),
                ]);
            }

            return $invite;
        });
    }
}
