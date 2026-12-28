<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Services\AuditTrail;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\DTOs\WebsiteOverview;
use Illuminate\Support\Facades\DB;

/**
 * Staff lift a suspension (P1-20): the website gets back the status it had, so a
 * published one is online again at once. The reason is required and audited.
 */
final class UnsuspendWebsite
{
    public function __construct(
        private readonly WebsiteModeration $websites,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * Null when the website does not exist, was deleted or is not suspended.
     */
    public function handle(string $websiteId, string $reason, User $staff): ?WebsiteOverview
    {
        return DB::transaction(function () use ($websiteId, $reason, $staff): ?WebsiteOverview {
            $before = $this->websites->find($websiteId);

            if ($before === null || $before->isDeleted() || ! $before->isSuspended()) {
                return null;
            }

            $website = $this->websites->unsuspend($websiteId);

            if ($website === null) {
                return null;
            }

            $this->audit->record($staff, 'website.unsuspended', AuditTrail::WEBSITE, $websiteId, $reason, [
                'restored_status' => $website->status,
            ]);

            return $website;
        });
    }
}
