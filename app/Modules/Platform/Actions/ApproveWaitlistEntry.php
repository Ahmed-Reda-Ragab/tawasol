<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Enums\WaitlistStatus;
use App\Modules\Platform\Mail\BetaInvitationMail;
use App\Modules\Platform\Models\BetaInvite;
use App\Modules\Platform\Models\WaitlistEntry;
use App\Modules\Platform\Services\AuditTrail;
use App\Modules\Platform\Services\BetaGate;
use App\Modules\Platform\Services\InviteCodes;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Staff let someone from the waitlist into the beta (P2-16): a single-use invite that
 * expires with its link (config beta.invite_link_days), and an email in the person's
 * language with a signed link to the sign-up page (BetaGate::signUpPage). Approving again
 * sends a new link; an unused invite from before is withdrawn, so only the newest works.
 * Audited; the email is queued once the transaction commits.
 */
final class ApproveWaitlistEntry
{
    public function __construct(
        private readonly AuditTrail $audit,
        private readonly InviteCodes $codes,
    ) {}

    public function handle(WaitlistEntry $entry, User $staff): WaitlistEntry
    {
        return DB::transaction(function () use ($entry, $staff): WaitlistEntry {
            $entry = WaitlistEntry::query()->with('invite')->lockForUpdate()->findOrFail($entry->id);
            $previous = $entry->invite;
            $resent = $previous !== null;

            if ($previous !== null && $previous->used_count === 0) {
                $previous->delete();
            }

            $expiresAt = CarbonImmutable::now()->addDays(max(1, (int) config('beta.invite_link_days', 14)));
            $invite = new BetaInvite([
                'code' => $this->codes->generate(),
                'max_uses' => 1,
                'expires_at' => $expiresAt,
            ]);
            $invite->creator()->associate($staff);
            $invite->save();

            $entry->forceFill([
                'status' => WaitlistStatus::Invited,
                'invite_id' => $invite->id,
                'approved_by' => $staff->getKey(),
                'approved_at' => now(),
            ])->save();

            $this->audit->record($staff, 'waitlist.approved', AuditTrail::WAITLIST_ENTRY, $entry->id, null, [
                'invite_id' => $invite->id,
                'resent' => $resent,
                'expires_at' => $expiresAt->toIso8601String(),
            ]);

            $link = URL::temporarySignedRoute('register', $expiresAt, array_filter([
                BetaGate::QUERY => $invite->code,
                'colleague' => $entry->colleague_code,
            ]));

            Mail::to($entry->email)->queue(
                (new BetaInvitationMail($link, $expiresAt))->locale($entry->locale)->afterCommit(),
            );

            return $entry->setRelation('invite', $invite);
        });
    }
}
