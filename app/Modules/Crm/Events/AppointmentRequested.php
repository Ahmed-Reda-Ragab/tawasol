<?php

declare(strict_types=1);

namespace App\Modules\Crm\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A visitor requested an appointment (plan §7.3, P3-16): its lead and appointments row are
 * committed. Dispatched after commit, beside LeadCreated, with ids only, so a queue payload
 * never holds the visitor's details (Crm\Contracts\AppointmentReader reads them).
 */
final readonly class AppointmentRequested implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $appointmentId,
        public string $leadId,
        public string $workspaceId,
        public ?string $websiteId,
    ) {}
}
