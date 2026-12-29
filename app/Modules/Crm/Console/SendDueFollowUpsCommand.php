<?php

declare(strict_types=1);

namespace App\Modules\Crm\Console;

use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Events\LeadFollowUpDue;
use App\Modules\Crm\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Raises LeadFollowUpDue for every open lead whose follow-up time has come and that
 * was not reminded of it yet (P3-05). Each lead is claimed first (follow_up_reminded_at
 * set only while its follow-up is still the one read), so two runs at once, or a run
 * after a crash, never remind twice for the same time. A new follow-up time clears
 * the claim (SetFollowUp). Runs every five minutes (CrmServiceProvider). System code:
 * it reads across workspaces.
 */
#[Signature('crm:follow-ups-due')]
#[Description('Remind owners of the follow-ups that are due')]
class SendDueFollowUpsCommand extends Command
{
    private const int CHUNK = 200;

    public function handle(): int
    {
        $now = CarbonImmutable::now();
        $reminded = 0;

        Lead::withoutWorkspaceScope()
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<=', $now)
            ->whereNull('follow_up_reminded_at')
            ->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost])
            ->select(['id', 'workspace_id', 'next_follow_up_at'])
            ->chunkById(self::CHUNK, function ($leads) use ($now, &$reminded): void {
                foreach ($leads as $lead) {
                    if ($this->claim($lead, $now)) {
                        LeadFollowUpDue::dispatch($lead->id, $lead->workspace_id, $lead->next_follow_up_at?->utc()->toIso8601String() ?? $now->toIso8601String());
                        $reminded++;
                    }
                }
            });

        $this->info("Sent {$reminded} follow-up reminder(s).");

        return self::SUCCESS;
    }

    /**
     * Marks the lead reminded, only while its follow-up is still the one read.
     */
    private function claim(Lead $lead, CarbonImmutable $now): bool
    {
        return Lead::withoutWorkspaceScope()
            ->whereKey($lead->id)
            ->where('next_follow_up_at', $lead->next_follow_up_at)
            ->whereNull('follow_up_reminded_at')
            ->update(['follow_up_reminded_at' => $now]) === 1;
    }
}
