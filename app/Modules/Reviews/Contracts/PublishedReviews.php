<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Contracts;

use App\Modules\Reviews\DTOs\PublishedReview;

/**
 * The client reviews owners have published, for the website section and the directory.
 */
interface PublishedReviews
{
    /**
     * The website's published reviews, newest first. Reads in the current workspace only.
     *
     * @return list<PublishedReview>
     */
    public function forWebsite(string $websiteId, int $limit): array;

    /**
     * How many published reviews each website has, whatever its workspace; those without any
     * are left out.
     *
     * @param  list<string>  $websiteIds
     * @return array<string, int> website id => count
     */
    public function counts(array $websiteIds): array;
}
