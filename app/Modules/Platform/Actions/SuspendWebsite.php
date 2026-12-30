<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Services\AuditTrail;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\DTOs\WebsiteOverview;
use Illuminate\Support\Facades\DB;

/**
 * Staff suspend a website (P1-20, plan §13): visitors see the "unavailable" page and the
 * owner cannot publish it until the suspension is lifted. The reason and
 * the message to the owner (Q6) are required and audited, and the website's open reports count as actioned.
 */
final class SuspendWebsite
{
    public function __construct(
        private readonly WebsiteModeration $websites,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * Null when the website does not exist or was deleted.
     */
    public function handle(string $websiteId, string $reason, string $ownerMessage, User $staff): ?WebsiteOverview
    {
        return DB::transaction(function () use ($websiteId, $reason, $ownerMessage, $staff): ?WebsiteOverview {
            $before = $this->websites->find($websiteId);

            if ($before === null || $before->isDeleted()) {
                return null;
            }

            $website = $this->websites->suspend($websiteId, $reason, $ownerMessage);

            if ($website === null) {
                return null;
            }

            $actioned = AbuseReport::query()
                ->where('website_id', $websiteId)
                ->whereIn('status', [AbuseReportStatus::Open, AbuseReportStatus::Reviewed])
                ->update(['status' => AbuseReportStatus::Actioned, 'reviewed_by' => $staff->getKey(), 'reviewed_at' => now(), 'updated_at' => now()]);

            $this->audit->record($staff, 'website.suspended', AuditTrail::WEBSITE, $websiteId, $reason, [
                'previous_status' => $before->status,
                'reports_actioned' => $actioned,
                'owner_message' => $ownerMessage,
            ]);

            return $website;
        });
    }
}
