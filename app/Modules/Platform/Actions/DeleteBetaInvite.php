<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Services\AuditTrail;
use Illuminate\Support\Facades\DB;

/**
 * Staff withdraw an invite code (P2-16): nobody can sign up with it any more. Accounts
 * already made with it stay. Audited with how many times it was used.
 */
final class DeleteBetaInvite
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function handle(BetaInvite $invite, User $staff): void
    {
        DB::transaction(function () use ($invite, $staff): void {
            $this->audit->record($staff, 'beta_invite.deleted', AuditTrail::BETA_INVITE, $invite->id, null, [
                'max_uses' => $invite->max_uses,
                'used_count' => $invite->used_count,
            ]);

            $invite->delete();
        });
    }
}
