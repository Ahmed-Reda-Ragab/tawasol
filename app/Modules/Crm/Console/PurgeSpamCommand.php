<?php

declare(strict_types=1);

namespace App\Modules\Crm\Console;

use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Deletes the submissions held as spam for longer than crm.spam.purge_after_days days
 * (P3-08), honeypot hits included. A submission that became a lead is never touched.
 * Runs every day (CrmServiceProvider). System code: it reads across workspaces.
 */
#[Signature('crm:purge-spam')]
#[Description('Delete the spam submissions older than the retention period')]
class PurgeSpamCommand extends Command
{
    public function handle(): int
    {
        $days = (int) config('crm.spam.purge_after_days', 30);

        $deleted = FormSubmission::withoutWorkspaceScope()
            ->where('spam_verdict', SpamVerdict::Spam)
            ->whereNull('lead_id')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Deleted {$deleted} spam submission(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
