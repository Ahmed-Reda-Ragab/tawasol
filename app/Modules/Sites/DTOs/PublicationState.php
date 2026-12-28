<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Modules\Sites\Enums\WebsiteStatus;
use Carbon\CarbonInterface;

/**
 * What the dashboard shows about a website's publication (P1-09): its status, its
 * public address, the version online and whether the draft has changed since.
 * $report is null when the checks were not run (the editor header).
 */
final readonly class PublicationState
{
    public function __construct(
        public WebsiteStatus $status,
        public bool $isLive,
        public string $url,
        public string $host,
        public ?int $versionNumber,
        public ?CarbonInterface $publishedAt,
        public bool $hasUnpublishedChanges,
        public ?PublishReport $report = null,
    ) {}

    /**
     * Whether the main button says "Update site" rather than "Publish".
     */
    public function isUpdate(): bool
    {
        return $this->isLive;
    }
}
