<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * One website on the owner's dashboard (WebsiteList): its name, its status ready for a
 * badge ($statusColor is an x-ui.badge color), and its public address while visitors can
 * see it ($url is null otherwise). route('websites.show', $id) opens it in the dashboard.
 */
final readonly class WebsiteCard
{
    public function __construct(
        public string $id,
        public string $name,
        public string $statusLabel,
        public string $statusColor,
        public bool $isLive,
        public ?string $url,
    ) {}
}
