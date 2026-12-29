<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use Carbon\CarbonImmutable;

/**
 * One lead as the dashboard lists it (P3-12): who it is from, ready to show (their name,
 * else how to reach them), and where it came from. formType is a crm.form_types key, or
 * null for a lead that did not come from a form. route('leads.show', $id) opens it.
 */
final readonly class RecentLead
{
    public function __construct(
        public string $id,
        public string $contactName,
        public ?string $formType,
        public ?string $websiteId,
        public CarbonImmutable $createdAt,
    ) {}
}
