<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use Carbon\CarbonImmutable;

/**
 * One appointment request as the alerts show it (P3-16), read through
 * Crm\Contracts\AppointmentReader.
 *
 * - status: requested, confirmed, declined, completed, no_show or cancelled.
 * - preferredDate (Y-m-d), timePreference (morning, afternoon, evening or specific) and
 *   preferredTime (H:i): what the visitor asked for.
 * - sensitive: the website handles health information (plan §13). Alerts then show only
 *   the name and the requested time, so notes, serviceId and answers are left empty here.
 * - answers: the other fields the visitor saw, without the note.
 * - locale: the language the visitor wrote in, when known.
 */
final readonly class AppointmentSummary
{
    /**
     * @param  list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}>  $answers
     */
    public function __construct(
        public string $id,
        public string $leadId,
        public string $status,
        public ?string $contactName,
        public ?string $email,
        public ?string $phone,
        public ?string $phoneE164,
        public ?string $serviceId,
        public string $preferredDate,
        public ?string $timePreference,
        public ?string $preferredTime,
        public ?string $notes,
        public bool $sensitive,
        public array $answers,
        public ?string $websiteId,
        public CarbonImmutable $createdAt,
        public ?string $locale,
    ) {}
}
