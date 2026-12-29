<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Platform\Models\AdminAuditLog;

/**
 * Writes owner actions to admin_audit_logs, next to what staff did (AuditTrail). The actor
 * column is cleared when the user is deleted, so a purged account leaves its audit rows
 * behind without anything that points to the person.
 */
final class DatabaseAuditLog implements AuditLog
{
    public function record(?int $actorId, string $action, string $subjectType, string $subjectId, array $meta = [], ?string $reason = null): void
    {
        AdminAuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'reason' => $reason,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
