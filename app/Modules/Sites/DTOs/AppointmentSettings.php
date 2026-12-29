<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * A website's appointment requests (P3-16, plan §7.3), stored in websites.settings.appointments:
 * whether they are on, and whether the website handles health information (the Doctor
 * preset), so alerts carry only the visitor's name and the requested time (plan §13).
 *
 * While they are off the Book Appointment section shows nothing on the public website, the
 * header offers no "Book appointment" button and the endpoint refuses requests.
 */
final readonly class AppointmentSettings
{
    /** The key in websites.settings. */
    public const string SETTING = 'appointments';

    public function __construct(
        public bool $enabled = false,
        public bool $sensitive = false,
    ) {}

    /**
     * The choice in a website's settings (or a snapshot's). Anything else is off.
     */
    public static function fromSettings(mixed $settings): self
    {
        $value = is_array($settings) ? ($settings[self::SETTING] ?? null) : null;

        if (! is_array($value)) {
            return new self;
        }

        return new self(($value['enabled'] ?? false) === true, ($value['sensitive'] ?? false) === true);
    }

    /**
     * @return array{enabled: bool, sensitive: bool}
     */
    public function toArray(): array
    {
        return ['enabled' => $this->enabled, 'sensitive' => $this->sensitive];
    }
}
