<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * How a lead entered the CRM (plan §6.3). Manual entry, appointments, booking
 * and import arrive with their phases, through the same intake (Principle 11).
 */
enum LeadOrigin: string
{
    case Form = 'form';
}
