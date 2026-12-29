<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One location in one language (P3-15), as website sections show it. The address is null
 * when it is not written in that language; the map link is https; the phone is in E.164
 * (phoneDisplay is the same number spaced for reading). hours lists every weekday, Saturday
 * first, or is empty when the location publishes no working hours.
 */
final readonly class LocationCard
{
    /**
     * @param  list<OpeningDay>  $hours
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $address,
        public ?string $mapUrl,
        public ?string $phone,
        public ?string $phoneDisplay,
        public array $hours,
    ) {}

    public function hasHours(): bool
    {
        return $this->hours !== [];
    }
}
