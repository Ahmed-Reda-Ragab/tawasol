<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Enums\AbuseReportStatus;
use App\Modules\Platform\Models\AbuseReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Clears the reporter's personal data from the reports closed more than
 * platform.abuse_reports.keep_personal_data_months months ago (Q7): the email, the IP hash,
 * and the free text, which may name people. The website, reason and outcome stay. An open
 * report is never touched. Runs every day (PlatformServiceProvider).
 */
#[Signature('abuse-reports:anonymize')]
#[Description('Clear the personal data of abuse reports closed longer ago than the retention period')]
class AnonymizeAbuseReportsCommand extends Command
{
    public function handle(): int
    {
        $months = max(1, (int) config('platform.abuse_reports.keep_personal_data_months', 6));

        $cleared = AbuseReport::query()
            ->where('status', '!=', AbuseReportStatus::Open)
            ->where('reviewed_at', '<', now()->subMonthsNoOverflow($months))
            ->where(static fn (Builder $personal): Builder => $personal
                ->whereNotNull('reporter_email')
                ->orWhereNotNull('ip_hash')
                ->orWhereNotNull('details'))
            ->update(['reporter_email' => null, 'ip_hash' => null, 'details' => null]);

        $this->info("Cleared the personal data of {$cleared} abuse report(s) closed more than {$months} months ago.");

        return self::SUCCESS;
    }
}
