<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\SpamVerdict;
use InvalidArgumentException;

/**
 * What a visitor sent, as the intake endpoint hands it to the CRM (plan §6.2).
 *
 * - formType: one of formTypes() (contact, callback, service_request, consultation, whatsapp,
 *   appointment).
 * - answers: every field shown to the visitor, with its label in the visitor's language
 *   as it was at submit time, so the inbox stays readable after the owner edits the form.
 * - name, email, phone, message: the standard fields, raw; the CRM normalizes them.
 * - utm: the request's UTM parameters; only utm_source, utm_medium, utm_campaign,
 *   utm_term and utm_content are kept.
 * - ipHash: a SHA-256 hex digest of the visitor's IP. Anything else is hashed
 *   again before it is stored, so a raw IP never reaches the database.
 * - spamVerdict: one of spamVerdicts() (clean, spam, suspect).
 * - appointment: what an appointment request asked for (P3-16); the lead then has
 *   origin appointment and an appointments row. Null for every other form, and for spam.
 */
final readonly class IntakeSubmission
{
    /** The spam verdicts, for callers outside the CRM (SpamVerdict is private to it). */
    public const string CLEAN = 'clean';

    public const string SPAM = 'spam';

    public const string SUSPECT = 'suspect';

    /**
     * @param  list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}>  $answers
     * @param  array<string, string|null>  $utm
     *
     * @throws InvalidArgumentException for an unknown form type or spam verdict
     */
    public function __construct(
        public string $workspaceId,
        public string $websiteId,
        public string $formType,
        public string $locale,
        public ?string $pageId,
        public ?string $sectionId,
        public ?string $serviceId,
        public array $answers,
        public ?string $name,
        public ?string $email,
        public ?string $phone,
        public ?string $message,
        public array $utm = [],
        public ?string $referrer = null,
        public ?string $ipHash = null,
        public ?string $userAgent = null,
        public string $spamVerdict = 'clean',
        public ?IntakeAppointment $appointment = null,
    ) {
        if (FormType::tryFrom($formType) === null) {
            throw new InvalidArgumentException("Unknown form type [{$formType}].");
        }

        if (SpamVerdict::tryFrom($spamVerdict) === null) {
            throw new InvalidArgumentException("Unknown spam verdict [{$spamVerdict}].");
        }
    }

    /**
     * The form types a submission may have.
     *
     * @return list<string>
     */
    public static function formTypes(): array
    {
        return array_map(static fn (FormType $type): string => $type->value, FormType::cases());
    }

    /**
     * The spam verdicts a submission may have.
     *
     * @return list<string>
     */
    public static function spamVerdicts(): array
    {
        return array_map(static fn (SpamVerdict $verdict): string => $verdict->value, SpamVerdict::cases());
    }
}
