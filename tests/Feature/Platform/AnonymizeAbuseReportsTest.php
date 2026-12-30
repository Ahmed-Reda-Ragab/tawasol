<?php

declare(strict_types=1);

use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;

it('clears the reporter\'s data from reports closed longer ago than the retention period, and only those', function (AbuseReportStatus $status, int $closedDaysAgo, bool $cleared): void {
    $this->travelTo('2027-08-15 03:30:00');
    $report = AbuseReport::factory()->create(['reporter_email' => 'visitor@example.com', 'ip_hash' => str_repeat('a', 64), 'details' => 'They took my photos.']);
    $report->forceFill(['status' => $status, 'reviewed_at' => $status === AbuseReportStatus::Open ? null : now()->subDays($closedDaysAgo), 'created_at' => now()->subYear()])->save();

    $this->artisan('abuse-reports:anonymize')->assertSuccessful();

    $kept = $report->fresh();

    expect([$kept->reporter_email, $kept->ip_hash, $kept->details])->toBe($cleared ? [null, null, null] : ['visitor@example.com', str_repeat('a', 64), 'They took my photos.'])
        ->and($kept->only(['website_slug', 'status']))->toBe(['website_slug' => $report->website_slug, 'status' => $status]);
})->with([
    'closed 7 months ago' => [AbuseReportStatus::Actioned, 215, true],
    'reviewed 7 months ago' => [AbuseReportStatus::Reviewed, 215, true],
    'closed 5 months ago' => [AbuseReportStatus::Actioned, 150, false],
    'still open after a year' => [AbuseReportStatus::Open, 0, false],
]);
