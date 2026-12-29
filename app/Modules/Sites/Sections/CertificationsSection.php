<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;

/**
 * The owner's certifications from the profile (P2-04), as a list or cards: the name,
 * the issuer, when it was issued and expires, and a link to check the credential.
 */
final class CertificationsSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::CERTIFICATIONS;
    }

    public function variants(): array
    {
        return ['list', 'cards'];
    }

    protected function defaultLimit(): int
    {
        return 6;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->certifications($locale, $ids, $limit);
    }
}
