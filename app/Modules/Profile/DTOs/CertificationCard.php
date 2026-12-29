<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One certificate in one language, as website sections show it. issued and expires are
 * the months written out in that language, or null when not given; the issuer is null
 * when it is not written in that language.
 */
final readonly class CertificationCard
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $issuer,
        public ?string $issued,
        public ?string $issuedDate,
        public ?string $expires,
        public ?string $expiryDate,
        public ?string $credentialUrl,
    ) {}
}
