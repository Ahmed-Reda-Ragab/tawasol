<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Enums\AppointmentStatus;

/**
 * Proposing another time for an appointment request (P3-16): a date and a time, and how
 * the visitor is asked. Only a request still waiting for an answer takes a proposal.
 */
class ProposeAppointmentTimeRequest extends AppointmentTimeRequest
{
    /** Its errors stay with its own form on the appointment page. */
    protected $errorBag = 'propose';

    protected function statuses(): array
    {
        return [AppointmentStatus::Requested];
    }
}
