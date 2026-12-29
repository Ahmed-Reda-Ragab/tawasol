<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Contracts\FollowUps;

/**
 * The FollowUps binding until follow-ups exist (P3-05): nothing is ever due.
 */
final class NoFollowUps implements FollowUps
{
    public function due(int $limit = 5): array
    {
        return [];
    }

    public function dueCount(): int
    {
        return 0;
    }
}
