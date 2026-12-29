<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * How a lead entered the CRM (plan §6.3): a website form, or added by hand by a member
 * (P3-06). Appointments, booking and import arrive with their phases, through the same
 * intake (Principle 11).
 */
enum LeadOrigin: string
{
    case Form = 'form';
    case Manual = 'manual';
}
