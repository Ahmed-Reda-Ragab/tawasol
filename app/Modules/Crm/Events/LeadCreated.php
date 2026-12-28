<?php

declare(strict_types=1);

namespace App\Modules\Crm\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A new lead reached the CRM (plan §6.2). Dispatched after commit, so listeners
 * (notifications, product events) always find the lead. Carries ids only, so
 * it never holds a visitor's personal data in a queue payload.
 */
final readonly class LeadCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  string  $formType  contact, callback, service_request, consultation or whatsapp
     */
    public function __construct(
        public string $leadId,
        public string $workspaceId,
        public ?string $websiteId,
        public string $formType,
    ) {}
}
