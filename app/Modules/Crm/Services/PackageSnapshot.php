<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Crm\DTOs\IntakeSubmission;

/**
 * The service a request names, as it is today, to keep with the request (S25). A failure is
 * reported and leaves the copy out: it never costs the owner the request itself.
 */
final readonly class PackageSnapshot
{
    public function __construct(private ServiceCatalog $catalog) {}

    /**
     * @return array<string, mixed>|null
     */
    public function of(IntakeSubmission $input): ?array
    {
        if ($input->serviceId === null) {
            return null;
        }

        return rescue(fn (): ?array => $this->catalog->requested(
            Locale::tryFrom($input->locale) ?? Locale::current(),
            (string) $input->serviceId,
            $input->serviceAddons,
        )?->toArray());
    }
}
