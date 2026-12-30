<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Which kind of form a lead came from (plan §6.2, D16). The inbox and the alerts
 * show it as a badge. Appointment requests (P3-16) come from the Book Appointment section, and quote
 * requests from the professionals directory (/explore/request), not from a website.
 */
enum FormType: string
{
    case Contact = 'contact';
    case Callback = 'callback';
    case ServiceRequest = 'service_request';
    case Consultation = 'consultation';
    case Whatsapp = 'whatsapp';
    case Appointment = 'appointment';
    case QuoteRequest = 'quote_request';

    /**
     * The badge text, in the given language or the current one.
     */
    public function label(?string $locale = null): string
    {
        return __('crm.form_types.'.$this->value, [], $locale);
    }

    /**
     * Badge color in the dashboard.
     */
    public function color(): string
    {
        return match ($this) {
            self::Contact => 'stone',
            self::Callback => 'amber',
            self::ServiceRequest => 'brand',
            self::Consultation => 'blue',
            self::Whatsapp => 'green',
            self::Appointment => 'violet',
            self::QuoteRequest => 'brand',
        };
    }
}
