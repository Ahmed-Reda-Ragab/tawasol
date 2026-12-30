<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * What Sites\Contracts\FormProtection found in a public form sent from another module's page.
 */
final readonly class FormScreening
{
    /**
     * @param  string|null  $error  why the visitor must send again; null when the form may go on
     * @param  string  $verdict  a verdict of Crm\DTOs\IntakeSubmission (clean, spam or suspect)
     * @param  string|null  $spamReason  IntakeSubmission::REASON_HONEYPOT or REASON_TOO_FAST
     */
    public function __construct(
        public ?string $error,
        public string $verdict,
        public ?string $spamReason = null,
    ) {}
}
