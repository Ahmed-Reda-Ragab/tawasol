<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

use App\Enums\Locale;
use App\Modules\Catalog\DTOs\RequestedPackage;
use App\Modules\Catalog\DTOs\ServiceCard;

/**
 * Read access to the current workspace's services, for other modules (Sites, Crm).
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

    /**
     * The names of the services with these ids, paused and deleted ones included, so a
     * lead still says what it asked for (the leads list's service filter). Each name is
     * in the given language, else in another one. Unknown ids are left out.
     *
     * @param  list<string>  $ids
     * @return array<string, string> service id => name
     */
    public function names(Locale $locale, array $ids): array;

    /**
     * The service as it is today with the chosen add-ons, to keep with a request for it
     * (S25), named in the given language, else in another one. Ids that are not add-ons of
     * this service are ignored; null for an unknown service.
     *
     * @param  list<string>  $addonIds
     */
    public function requested(Locale $locale, string $serviceId, array $addonIds = []): ?RequestedPackage;
}
