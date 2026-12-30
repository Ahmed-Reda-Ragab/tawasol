<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\WebsiteOverview;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Websites across every workspace, for Tawasol staff (the admin area, P1-20) and for
 * the "Report this site" form (P1-21). Never use it in owner-facing code: it ignores
 * workspace boundaries.
 *
 * A suspended website (plan §4.2, §13) shows visitors a neutral "unavailable" page,
 * cannot be published or unpublished by its owner, and gets back the status it had
 * when the suspension is lifted.
 */
interface WebsiteModeration
{
    /**
     * Newest first, deleted websites included. The term matches the name or the address:
     * part of a slug, or a host or URL on the sites domain ("sara.tawasol.site/en").
     *
     * @param  string|null  $status  one of the keys of statuses()
     * @return LengthAwarePaginator<int, WebsiteOverview>
     */
    public function search(?string $term, ?string $status = null, int $perPage = 25): LengthAwarePaginator;

    /**
     * The website with this id, deleted or not; null when there is none.
     */
    public function find(string $websiteId): ?WebsiteOverview;

    /**
     * The website with this slug in its public address, whatever its status;
     * null when no website, or only a deleted one, has it.
     */
    public function findByAddress(string $slug): ?WebsiteOverview;

    /**
     * The statuses a website can have, in lifecycle order.
     *
     * @return array<string, string> status => label in the current language
     */
    public function statuses(): array;

    /**
     * The public address of a slug as people read it, without the scheme.
     */
    public function address(string $slug): string;

    /**
     * How many websites (deleted ones left out) have this status.
     */
    public function countWithStatus(string $status): int;

    /**
     * Suspends the website with the internal reason staff gave and their message to the
     * owner, which the owner sees (Q6). Suspending a suspended website only replaces both. Null when the website does not exist or was deleted.
     */
    public function suspend(string $websiteId, string $reason, string $ownerMessage): ?WebsiteOverview;

    /**
     * Lifts the suspension: the website gets back the status it had (a published website
     * is online again at once). Null when the website does not exist or was deleted;
     * a website that is not suspended is returned unchanged.
     */
    public function unsuspend(string $websiteId): ?WebsiteOverview;
}
