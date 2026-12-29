<?php

declare(strict_types=1);

namespace App\Modules\Workspace\DTOs;

use Carbon\CarbonImmutable;

/**
 * One row of the admin workspaces list. $beta: created through the private beta (P2-16).
 */
final readonly class WorkspaceSummary
{
    public function __construct(
        public string $id,
        public string $name,
        public string $ownerName,
        public string $ownerEmail,
        public int $membersCount,
        public string $defaultLocale,
        public CarbonImmutable $createdAt,
        public bool $beta = false,
    ) {}
}
