<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use Carbon\CarbonImmutable;

/**
 * A website as Tawasol staff see it (WebsiteModeration): who it belongs to, where it
 * is online and its status. $status is a WebsiteStatus value; $statusLabel and
 * $statusColor (a badge color) are ready for display. $suspendedReason is internal; the owner
 * sees $suspendedMessage.
 */
final readonly class WebsiteOverview
{
    public const string SUSPENDED = 'suspended';

    /**
     * @param  list<string>  $languages  its languages, the default first
     */
    public function __construct(
        public string $id,
        public string $workspaceId,
        public string $name,
        public string $slug,
        public string $host,
        public string $url,
        public string $status,
        public string $statusLabel,
        public string $statusColor,
        public array $languages,
        public ?int $publishedVersion,
        public ?CarbonImmutable $publishedAt,
        public ?string $suspendedReason,
        public ?string $suspendedMessage,
        public ?CarbonImmutable $suspendedAt,
        public CarbonImmutable $createdAt,
        public ?CarbonImmutable $deletedAt = null,
    ) {}

    public function isSuspended(): bool
    {
        return $this->status === self::SUSPENDED;
    }

    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }
}
