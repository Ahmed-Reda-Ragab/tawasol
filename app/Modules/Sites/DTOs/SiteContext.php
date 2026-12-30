<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;

/**
 * What every section of a rendered page shares: the language shown, the owner's
 * live profile, whether this is the owner's draft preview, and the types of the page's
 * visible sections, so one section can lead to another (the services cards' "Request this
 * service" button to the service request form). SectionRenderer::renderSections fills them.
 * appointments says the website takes appointment requests (AppointmentSettings), so the
 * Book Appointment section shows its form. websiteId is what the client reviews section reads by.
 */
final readonly class SiteContext
{
    /**
     * @param  list<string>  $sectionTypes
     */
    public function __construct(
        public Locale $locale,
        public ?ProfileCard $profile,
        public bool $preview = false,
        public array $sectionTypes = [],
        public bool $appointments = false,
        public ?string $websiteId = null,
    ) {}

    /**
     * The same context on a page with sections of these types.
     *
     * @param  list<string>  $types
     */
    public function onPage(array $types): self
    {
        return new self($this->locale, $this->profile, $this->preview, array_values(array_unique($types)), $this->appointments, $this->websiteId);
    }

    /**
     * Whether the page has a visible section of the type.
     */
    public function hasSection(string $type): bool
    {
        return in_array($type, $this->sectionTypes, true);
    }
}
