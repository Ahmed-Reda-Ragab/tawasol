<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\PublishedWebsite;

/**
 * The current workspace's published websites, for Billing when a plan drops below them
 * (P4-05, plan §9.3): the owner picks which stay published, and the rest are unpublished.
 * Unpublishing deletes nothing; the websites stay editable and can be published again.
 */
interface PublishedWebsites
{
    /**
     * The websites visitors can see now, the most recently published first.
     *
     * @return list<PublishedWebsite>
     */
    public function live(): array;

    /**
     * Takes these websites offline, like their owner's "Unpublish"; ids that are not live
     * (or not in the workspace) are skipped.
     *
     * @param  list<string>  $ids
     * @return int how many went offline
     */
    public function unpublish(array $ids): int;
}
