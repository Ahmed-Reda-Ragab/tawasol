<?php

declare(strict_types=1);

namespace App\Modules\Sites\Listeners;

use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Sites\Jobs\SendAutoReply;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Throwable;

/**
 * Queues the auto-reply to the visitor of a new lead from a website form (P3-09),
 * inside the lead's workspace, so the visitor's request never waits for the mail
 * provider; nothing is queued for a website whose auto-reply is off. Spam makes no
 * lead, and a lead moved out of the spam folder later gets none either. Never fails
 * the code that raised the event.
 */
final class QueueAutoReply
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    public function handle(LeadCreated $event): void
    {
        if ($event->released || $event->websiteId === null) {
            return;
        }

        $workspace = $this->workspaces->find($event->workspaceId);

        if ($workspace === null) {
            return;
        }

        try {
            $this->current->runAs($workspace, static function () use ($event): void {
                $website = Website::query()->find($event->websiteId);

                if ($website !== null && AutoReplySettings::of($website)->enabled) {
                    SendAutoReply::dispatch($event->leadId, $website->id);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
