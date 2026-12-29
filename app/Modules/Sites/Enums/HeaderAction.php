<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\AppointmentSettings;

/**
 * Where the main button in a website's header leads (P1-45), stored in
 * websites.settings.header_action: the first section of that type on the page, or wa.me
 * for WhatsApp. Without such a section the header falls back to the contact section, and
 * without one of those it shows no button (HeaderButton::choose).
 *
 * "Book appointment" (P3-16) leads to the Book Appointment section and exists only while
 * the website's appointments are on (AppointmentSettings): otherwise it reads as contact.
 */
enum HeaderAction: string
{
    case Contact = 'contact';
    case ServiceRequest = 'service_request';
    case Consultation = 'consultation';
    case WhatsApp = 'whatsapp';
    case BookAppointment = 'book_appointment';

    /** The key in websites.settings. */
    public const string SETTING = 'header_action';

    /**
     * The choice in a website's settings. Anything else falls back to contact.
     */
    public static function fromSettings(mixed $settings): self
    {
        $value = is_array($settings) ? ($settings[self::SETTING] ?? null) : null;
        $choice = is_string($value) ? (self::tryFrom($value) ?? self::Contact) : self::Contact;

        return in_array($choice, self::available($settings), true) ? $choice : self::Contact;
    }

    /**
     * The choices a website with these settings offers: "Book appointment" only while its
     * appointments are on.
     *
     * @return list<self>
     */
    public static function available(mixed $settings): array
    {
        $appointments = AppointmentSettings::fromSettings($settings)->enabled;

        return array_filter(self::cases(), static fn (self $choice): bool => $choice !== self::BookAppointment || $appointments);
    }

    /**
     * The section type the button leads to.
     */
    public function sectionType(): string
    {
        return $this === self::BookAppointment ? 'appointment' : $this->value;
    }

    /**
     * The button's words on the website, in its language.
     */
    public function buttonLabel(Locale $locale): string
    {
        return (string) __('site.header_action.'.$this->value, [], $locale->value);
    }

    /**
     * The choice's name in the dashboard.
     */
    public function label(): string
    {
        return (string) __('websites.header_action.choices.'.$this->value);
    }
}
