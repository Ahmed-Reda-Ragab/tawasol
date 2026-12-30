<?php

declare(strict_types=1);

namespace App\Modules\Crm\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A contact was erased at their request (P3-13). Dispatched inside the erasure's transaction,
 * so other modules erase what they hold about the contact with it. Carries ids only.
 */
final readonly class ContactErased
{
    use Dispatchable;

    /**
     * @param  list<string>  $leadIds
     */
    public function __construct(
        public string $contactId,
        public string $workspaceId,
        public array $leadIds,
    ) {}
}
