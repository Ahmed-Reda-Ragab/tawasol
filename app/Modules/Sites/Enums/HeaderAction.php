<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

use App\Enums\Locale;

/**
 * Where the main button in a website's header leads (P1-45), stored in
 * websites.settings.header_action: the first section of that type on the page, or wa.me
 * for WhatsApp. Booking joins later. Without such a section the header falls back to the
 * contact section, and without one of those it shows no button (HeaderButton::choose).
 */
enum HeaderAction: string
{
    case Contact = 'contact';
    case ServiceRequest = 'service_request';
    case Consultation = 'consultation';
    case WhatsApp = 'whatsapp';

    /** The key in websites.settings. */
    public const string SETTING = 'header_action';

    /**
     * The choice in a website's settings. Anything else falls back to contact.
     */
    public static function fromSettings(mixed $settings): self
    {
        $value = is_array($settings) ? ($settings[self::SETTING] ?? null) : null;

        return is_string($value) ? (self::tryFrom($value) ?? self::Contact) : self::Contact;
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
