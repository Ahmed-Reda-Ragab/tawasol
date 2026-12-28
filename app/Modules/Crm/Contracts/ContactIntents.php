<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\ContactIntent;

/**
 * Records visitors' moves to contact the owner outside a form (P1-44): the WhatsApp
 * clicks of a published website, which the public click endpoint reports. It runs in
 * the intent's workspace, so the public endpoint needs no current workspace.
 */
interface ContactIntents
{
    public function record(ContactIntent $intent): void;
}
