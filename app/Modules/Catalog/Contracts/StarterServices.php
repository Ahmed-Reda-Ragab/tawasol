<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

/**
 * Writes the first few services, for other modules (the Sites onboarding wizard, P2-12).
 */
interface StarterServices
{
    /**
     * Saves the services named in order. The first names rename the services in $ids that
     * still exist, the others are added at the end of the list (active, price on request,
     * in the workspace currency), and the services in $ids left without a name are deleted.
     * Only names are written, so whatever the owner added on the services screen stays.
     *
     * @param  list<array<string, string|null>>  $names  each service's name, by locale code
     * @param  list<string>  $ids  the services this list saved before
     * @return list<string> the ids of the saved services, in order
     */
    public function save(array $names, array $ids = []): array;

    /**
     * The names of the services with these ids that still exist, in the order given, for
     * filling the form in again.
     *
     * @param  list<string>  $ids
     * @return list<array<string, string>> each service's name, by locale code
     */
    public function names(array $ids): array;
}
