<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\WebsiteCard;

/**
 * The current workspace's websites as the owner's dashboard lists them (P3-12). Read-only.
 */
interface WebsiteList
{
    /**
     * Every website (deleted ones left out), newest first.
     *
     * @return list<WebsiteCard>
     */
    public function all(): array;
}
