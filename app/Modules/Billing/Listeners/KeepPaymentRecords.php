<?php

declare(strict_types=1);

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentRecord;
use App\Modules\Workspace\Events\WorkspacePurging;

/**
 * Copies the paid payments of a workspace that is being purged into payment_records, without
 * personal data (Q13); the payments themselves go with the workspace's rows afterwards. A
 * purge that failed runs again the next day, so a receipt already kept is left as it is.
 */
final class KeepPaymentRecords
{
    public function handle(WorkspacePurging $event): void
    {
        Payment::withoutWorkspaceScope()
            ->with('plan')
            ->where('workspace_id', $event->workspaceId)
            ->whereNotNull('receipt_number')
            ->whereNotNull('paid_at')
            ->each(static function (Payment $payment): void {
                PaymentRecord::query()->firstOrCreate(['receipt_number' => $payment->receipt_number], [
                    'plan' => $payment->plan->key,
                    'amount' => $payment->amount,
                    'list_amount' => $payment->list_amount,
                    'discount_percent' => $payment->discount_percent,
                    'currency' => $payment->currency,
                    'period_months' => $payment->period_months,
                    'gateway' => $payment->gateway,
                    'paid_at' => $payment->paid_at,
                ]);
            });
    }
}
