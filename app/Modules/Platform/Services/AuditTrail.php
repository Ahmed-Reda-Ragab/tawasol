<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Models\User;
use App\Modules\Platform\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Collection;

/**
 * The admin audit log (P1-20): what staff did, to what, and why. Call it inside the
 * transaction of the change it describes, so neither exists without the other.
 */
final class AuditTrail
{
    public const string WEBSITE = 'website';

    public const string ABUSE_REPORT = 'abuse_report';

    public const string BETA_INVITE = 'beta_invite';

    public const string WAITLIST_ENTRY = 'waitlist_entry';

    /**
     * @param  string  $action  e.g. website.suspended
     * @param  array<string, scalar|null>  $meta  facts about the change; no personal data
     */
    public function record(User $actor, string $action, string $subjectType, string $subjectId, ?string $reason = null, array $meta = []): AdminAuditLog
    {
        return AdminAuditLog::query()->create([
            'actor_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'reason' => $reason,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * What was done to one record, newest first, with who did it.
     *
     * @return Collection<int, AdminAuditLog>
     */
    public function of(string $subjectType, string $subjectId, int $limit = 50): Collection
    {
        return AdminAuditLog::query()
            ->with('actor')
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
