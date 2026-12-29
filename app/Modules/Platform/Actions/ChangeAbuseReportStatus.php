<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Models\User;
use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use App\Modules\Platform\Services\AuditTrail;
use Illuminate\Support\Facades\DB;

/**
 * Staff move a report through review (P1-21). Each change is audited with the old and
 * new status; choosing the status it already has changes nothing.
 */
final class ChangeAbuseReportStatus
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function handle(AbuseReport $report, AbuseReportStatus $status, User $staff): void
    {
        $from = $report->status;

        if ($from === $status) {
            return;
        }

        DB::transaction(function () use ($report, $from, $status, $staff): void {
            $report->forceFill(['status' => $status, 'reviewed_by' => $staff->getKey(), 'reviewed_at' => now()])->save();

            $this->audit->record($staff, 'abuse_report.status_changed', AuditTrail::ABUSE_REPORT, $report->id, null, [
                'from' => $from->value,
                'to' => $status->value,
                'website_id' => $report->website_id,
            ]);
        });
    }
}
