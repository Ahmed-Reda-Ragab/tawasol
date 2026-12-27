<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

use App\Enums\Locale;
use App\Modules\Catalog\DTOs\ServiceCard;

/**
 * Read access to the current workspace's services, for other modules (Sites).
 */
interface ServiceCatalog
{
    /**
     * Active services named in the given language, in the owner's order. With
     * $ids, only those services (still in the owner's order); with $limit, at most that many.
     *
     * @param  list<string>|null  $ids
     * @return list<ServiceCard>
     */
    public function active(Locale $locale, ?array $ids = null, ?int $limit = null): array;
}
