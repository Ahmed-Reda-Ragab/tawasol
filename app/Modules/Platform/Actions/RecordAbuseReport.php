<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Modules\Platform\Enums\AbuseReason;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Sites\DTOs\WebsiteOverview;

/**
 * Stores a visitor's report about a website for staff review (P1-21). The IP is kept
 * only as a keyed hash, enough to spot one person sending many reports.
 */
final class RecordAbuseReport
{
    public function handle(WebsiteOverview $website, AbuseReason $reason, ?string $details, ?string $reporterEmail, ?string $ip): AbuseReport
    {
        return AbuseReport::query()->create([
            'website_id' => $website->id,
            'website_slug' => $website->slug,
            'reason' => $reason,
            'details' => filled($details) ? $details : null,
            'reporter_email' => filled($reporterEmail) ? mb_strtolower($reporterEmail) : null,
            'ip_hash' => $ip === null ? null : hash_hmac('sha256', $ip, (string) config('app.key')),
        ]);
    }
}
