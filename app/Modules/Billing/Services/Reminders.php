<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Enums\ReminderKind;
use App\Modules\Billing\Models\BillingReminder;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use Closure;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a billing email to the workspace owner once (S16-03): the reminder is recorded in
 * billing_reminders under its kind and key first, and the unique index turns a second
 * attempt (billing:advance run twice, a repeated webhook) into nothing. The email is queued
 * in the owner's language and only after the transaction around it commits.
 */
final class Reminders
{
    public function __construct(
        private readonly WorkspaceOwners $owners,
    ) {}

    /**
     * @param  Closure(User): (Mailable&ShouldQueueAfterCommit)  $mail  builds the email for the owner, queued once the transaction commits
     * @return bool whether the email was queued now
     */
    public function sendOnce(Subscription $subscription, ReminderKind $kind, string $key, Closure $mail): bool
    {
        $reminder = BillingReminder::query()->createOrFirst([
            'subscription_id' => $subscription->id,
            'kind' => $kind,
            'key' => $key,
        ]);

        if (! $reminder->wasRecentlyCreated) {
            return false;
        }

        $owner = $this->owners->ownerOf($subscription->workspace_id);

        if ($owner === null) {
            return false;
        }

        Mail::to($owner)->queue($mail($owner));

        return true;
    }

    public function wasSent(Subscription $subscription, ReminderKind $kind, string $key): bool
    {
        return BillingReminder::query()
            ->where('subscription_id', $subscription->id)
            ->where('kind', $kind)
            ->where('key', $key)
            ->exists();
    }
}
