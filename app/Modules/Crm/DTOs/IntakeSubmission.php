<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use InvalidArgumentException;

/**
 * What reaches the CRM through its intake (plan §6.2): a visitor's form, handed over by
 * the intake endpoint, or a lead a member adds by hand (P3-06).
 *
 * - websiteId: the website a form was sent on; null for a manual lead.
 * - formType: one of formTypes() (contact, callback, service_request, consultation, whatsapp,
 *   appointment, quote_request); required for a form, null or a type for a manual lead.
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
 * - spamReason: why the endpoint calls it spam, one of REASON_HONEYPOT or REASON_TOO_FAST.
 *   The CRM adds its own checks (block list, links) on top.
 * - origin: ORIGIN_FORM, or ORIGIN_MANUAL for a lead a member adds by hand. A manual lead
 *   stores no submission, skips the spam checks and alerts nobody.
 * - actorId: the member who added a manual lead.
 * - source: where the person came from (S24), one of LeadSource's values, when the caller
 *   knows; else the CRM works it out from the form type and the UTM parameters.
 * - serviceAddons: ids of the service's add-ons the visitor chose (S25). The CRM keeps the
 *   service, its price and these add-ons as they are now; unknown ids are ignored.
 * - files: the files sent with the form (S27), whose names are in the answers. They are kept
 *   as far as the plan's storage allows, and never for spam.
 */
final readonly class IntakeSubmission
{
    /** The spam verdicts, for callers outside the CRM (SpamVerdict is private to it). */
    public const string CLEAN = 'clean';

    public const string SPAM = 'spam';

    public const string SUSPECT = 'suspect';

    /** Why the endpoint holds a submission as spam: the hidden field was filled. */
    public const string REASON_HONEYPOT = 'honeypot';

    /** Why the endpoint holds a submission as spam: sent sooner than a person could fill it. */
    public const string REASON_TOO_FAST = 'too_fast';

    /** A visitor's website form. */
    public const string ORIGIN_FORM = 'form';

    /** A lead a member adds by hand (P3-06). */
    public const string ORIGIN_MANUAL = 'manual';

    /**
     * @param  list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}>  $answers
     * @param  array<string, string|null>  $utm
     * @param  list<string>  $serviceAddons
     * @param  list<IntakeFile>  $files
     *
     * @throws InvalidArgumentException for an unknown form type, spam verdict, spam reason, origin or source,
     *                                  or a form without a form type
     */
    public function __construct(
        public string $workspaceId,
        public ?string $websiteId,
        public ?string $formType,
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
        public ?string $spamReason = null,
        public string $origin = 'form',
        public ?int $actorId = null,
        public ?string $source = null,
        public array $serviceAddons = [],
        public array $files = [],
    ) {
        $origin = LeadOrigin::tryFrom($origin) ?? throw new InvalidArgumentException("Unknown origin [{$origin}].");

        if ($formType !== null && FormType::tryFrom($formType) === null) {
            throw new InvalidArgumentException("Unknown form type [{$formType}].");
        }

        if ($origin === LeadOrigin::Form && $formType === null) {
            throw new InvalidArgumentException('A form submission needs its form type.');
        }

        if (SpamVerdict::tryFrom($spamVerdict) === null) {
            throw new InvalidArgumentException("Unknown spam verdict [{$spamVerdict}].");
        }

        if ($spamReason !== null && SpamReason::tryFrom($spamReason) === null) {
            throw new InvalidArgumentException("Unknown spam reason [{$spamReason}].");
        }

        if ($source !== null && LeadSource::tryFrom($source) === null) {
            throw new InvalidArgumentException("Unknown source [{$source}].");
        }
    }

    /**
     * True for a lead a member adds by hand.
     */
    public function isManual(): bool
    {
        return $this->origin === self::ORIGIN_MANUAL;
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
