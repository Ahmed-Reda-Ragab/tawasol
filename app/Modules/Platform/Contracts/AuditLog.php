<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

/**
 * The audit log for the owner actions the plan audits (plan §13): data exports, workspace
 * deletion and contact erasure; also subscription changes and the billing tools staff use
 * (P4-03, P4-07), with the reason staff give. Rows go to the same table as the admin audit log, are only
 * ever added, and never hold personal data: an actor id (cleared when the user is deleted),
 * an action, the subject's type and id, and scalar facts.
 *
 *     app(AuditLog::class)->record($user->id, 'crm.contacts_exported', AuditLog::WORKSPACE, $workspaceId, ['rows' => 12]);
 *
 * Call it inside the transaction of the change it describes, so neither exists without the other.
 */
interface AuditLog
{
    public const string WORKSPACE = 'workspace';

    public const string CONTACT = 'contact';

    public const string WEBSITE = 'website';

    /**
     * @param  int|null  $actorId  the user who acted; null for the system (a scheduled purge)
     * @param  string  $action  e.g. workspace.deletion_requested, at most 60 characters
     * @param  string  $subjectType  one of the constants above
     * @param  array<string, scalar|null>  $meta  counts, keys and ids only; no names, emails or free text
     * @param  string|null  $reason  why staff did it, when staff act in the admin area (billing, P4-07)
     */
    public function record(?int $actorId, string $action, string $subjectType, string $subjectId, array $meta = [], ?string $reason = null): void;
}
