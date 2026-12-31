<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use Carbon\CarbonImmutable;

/**
 * One lead as the alerts show it (P1-14), read through Crm\Contracts\LeadReader.
 *
 * - formType: contact, callback, service_request, consultation or whatsapp, or null
 *   for a lead that did not come from a form. Its label is crm.form_types.{formType}.
 * - status: new, contacted, qualified, proposal_sent, negotiation, won or lost.
 * - contactName, email, phone, phoneE164: the contact's details as the CRM holds them
 *   (phone as typed; phoneE164 when it could be read).
 * - answers: every field the visitor saw, with its label as it was at submit time.
 * - locale: the language the visitor wrote in, when known.
 * - nextFollowUpAt: when the owner plans to follow the lead up (P3-05), if they do.
 */
final readonly class LeadSummary
{
    /**
     * @param  list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}>  $answers
     */
    public function __construct(
        public string $id,
        public ?string $formType,
        public string $status,
        public ?string $contactName,
        public ?string $email,
        public ?string $phone,
        public ?string $phoneE164,
        public ?string $message,
        public array $answers,
        public ?string $websiteId,
        public CarbonImmutable $createdAt,
        public ?string $locale,
        public ?CarbonImmutable $nextFollowUpAt = null,
    ) {}
}
