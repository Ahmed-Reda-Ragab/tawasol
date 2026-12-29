<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Forms;

use App\Enums\Locale;
use App\Modules\Sites\Enums\FormOutcomeStatus;

/**
 * What the public form endpoint answers a visitor (P1-11, ReceiveSiteForm).
 *
 * - errors: input key => messages, in the visitor's language. FormSchema::FORM_ERROR holds
 *   the messages about the whole form (an expired page, a failed challenge).
 * - message: the thank-you message once sent, else the first error.
 * - whatsapp: the wa.me link to the owner with a summary, when the form asks for it.
 * - token: a fresh form token the visitor can send again with at once.
 * - old: the visitor's answers, to fill the form in again after an error.
 * - anchor: the section's anchor on the page, to send the visitor back to.
 */
final readonly class FormOutcome
{
    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $old
     */
    public function __construct(
        public FormOutcomeStatus $status,
        public Locale $locale,
        public string $sectionId,
        public string $anchor,
        public string $message,
        public array $errors = [],
        public ?string $whatsapp = null,
        public ?string $token = null,
        public array $old = [],
    ) {}

    public function isSent(): bool
    {
        return $this->status === FormOutcomeStatus::Sent;
    }
}
