<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\IntakeResult;
use App\Modules\Crm\DTOs\IntakeSubmission;

/**
 * The one way into the CRM (plan §6.2, Principle 11). The public form endpoint
 * (P1-11) calls it; appointment requests and manual entry will too.
 *
 * It stores the submission first, in its own transaction, so nothing that
 * follows can lose it (Principle 9). A clean or suspect submission then finds or
 * creates the contact and creates a lead in a second transaction; if that fails,
 * the error is reported and the submission waits with processed_at null. Spam
 * creates no contact or lead. Plan limits are never checked.
 *
 * Call it outside any database transaction: LeadCreated is dispatched after commit.
 * It runs in the submission's workspace, so the public endpoint needs no current
 * workspace; inside a dashboard request, the submission must be for the current one.
 */
interface Intake
{
    public function record(IntakeSubmission $submission): IntakeResult;
}
