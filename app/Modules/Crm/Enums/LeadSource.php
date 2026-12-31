<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

use App\Modules\Crm\DTOs\IntakeSubmission;

/**
 * Where a lead came from (S24), worked out when it arrives and correctable by the owner.
 * Not to be confused with LeadOrigin, which is how it entered the CRM.
 */
enum LeadSource: string
{
    /** A form on the website, when nothing says how the visitor got there. */
    case Website = 'website';

    case QrCode = 'qr';

    /** A link the owner shared, or the address opened directly. */
    case Direct = 'direct';

    case Directory = 'directory';

    /** A link with UTM parameters. */
    case Campaign = 'campaign';

    /** Someone sent them; only the owner can know this. */
    case Referral = 'referral';

    case Manual = 'manual';

    /**
     * The source of what reached the intake. UTM parameters come before the page's own
     * marker, since the owner wrote them for that very link.
     */
    public static function of(IntakeSubmission $input): self
    {
        $given = self::tryFrom((string) $input->source);

        return match (true) {
            $input->isManual() => $given ?? self::Manual,
            $input->formType === FormType::QuoteRequest->value => self::Directory,
            array_filter($input->utm, static fn (?string $value): bool => $value !== null && trim($value) !== '') !== [] => self::Campaign,
            default => $given ?? self::Website,
        };
    }

    public function label(): string
    {
        return __('crm.sources.'.$this->value);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $source): array => [$source->value, $source->label()], self::cases()), 1, 0);
    }
}
