<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Which kind of form a lead came from (plan §6.2, D16). The inbox and the alerts
 * show it as a badge. Appointment requests join in Phase 3.
 */
enum FormType: string
{
    case Contact = 'contact';
    case Callback = 'callback';
    case ServiceRequest = 'service_request';
    case Consultation = 'consultation';
    case Whatsapp = 'whatsapp';
}
