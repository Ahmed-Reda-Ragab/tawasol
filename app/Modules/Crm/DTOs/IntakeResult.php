<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

/**
 * What the intake did with a submission. The submission is always stored; the
 * contact and lead are null for spam, and when creating them failed (the error
 * is reported and the submission is kept for a retry).
 */
final readonly class IntakeResult
{
    public function __construct(
        public string $submissionId,
        public ?string $contactId,
        public ?string $leadId,
        public bool $isSpam,
    ) {}
}
