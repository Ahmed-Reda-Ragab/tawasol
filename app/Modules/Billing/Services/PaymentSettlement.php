<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\ReminderKind;
use App\Modules\Billing\Events\PaymentReceived;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Mail\PaymentReceivedMail;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Platform\Contracts\AuditLog;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Settles payments (S16-04), inside the payment's workspace: a paid payment gets the next
 * receipt number, starts or extends its subscription (SubscriptionLifecycle::applyPeriod),
 * is audited, and the owner is thanked with the receipt link (once). A failed one is only
 * marked. A recurring renewal the gateway charged becomes a paid payment of its own.
 */
final class PaymentSettlement
{
    public function __construct(
        private readonly SubscriptionLifecycle $lifecycle,
        private readonly Receipts $receipts,
        private readonly Reminders $reminders,
        private readonly PlanCatalog $catalog,
        private readonly AuditLog $audit,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @param  int|null  $staffId  the staff member who confirmed a manual payment
     *
     * @throws BillingActionRefused when the payment is no longer pending
     */
    public function markPaid(Payment $payment, ?string $gatewayRef = null, ?string $subscriptionRef = null, ?int $staffId = null, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $gatewayRef, $subscriptionRef, $staffId, $reason): Payment {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw BillingActionRefused::paymentNotPending();
            }

            $paidAt = now();
            $locked->forceFill([
                'status' => PaymentStatus::Paid,
                'paid_at' => $paidAt,
                'receipt_number' => $this->receipts->next($paidAt),
                'gateway_ref' => $gatewayRef ?? $locked->gateway_ref,
                'confirmed_by' => $staffId,
            ])->save();

            $plan = $this->catalog->findById($locked->plan_id) ?? $locked->plan;
            $subscription = $this->lifecycle->applyPeriod(
                $plan,
                $locked->period_months,
                $locked->billing_mode,
                $locked->currency,
                $locked->gateway,
                $subscriptionRef,
                $staffId,
                $reason,
            );

            $locked->subscription()->associate($subscription);
            $locked->save();

            $this->audit->record($staffId, 'payment.paid', AuditLog::WORKSPACE, $locked->workspace_id, [
                'payment_id' => $locked->id,
                'subscription_id' => $subscription->id,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'receipt' => $locked->receipt_number,
                'gateway' => $locked->gateway,
            ], $reason);

            PaymentReceived::dispatch($locked->workspace_id, $locked->id, $plan->key, $locked->amount, $locked->currency, (string) $locked->receipt_number);

            $this->thank($locked, $subscription);

            $payment->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }

    /**
     * The gateway refused the payment. A payment that is not pending any more is left as it is.
     */
    public function markFailed(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                return;
            }

            $locked->forceFill(['status' => PaymentStatus::Failed, 'failed_at' => now()])->save();

            $this->audit->record(null, 'payment.failed', AuditLog::WORKSPACE, $locked->workspace_id, [
                'payment_id' => $locked->id,
                'gateway' => $locked->gateway,
            ]);
        });
    }

    /**
     * The gateway charged a recurring subscription for its next period: a paid payment for the
     * same plan and months (at the plan's price unless the gateway says otherwise) extends it.
     */
    public function recordRenewal(Subscription $subscription, ?int $amount, ?string $currency, ?string $gatewayRef): Payment
    {
        $plan = $this->catalog->findById($subscription->plan_id) ?? $subscription->plan;
        $months = $subscription->period_months ?? 1;
        $currency ??= $subscription->currency ?? 'EGP';

        $payment = Payment::query()->create([
            'plan_id' => $plan->id,
            'amount' => $amount ?? $plan->priceFor($currency, $months)->amount ?? 0,
            'currency' => $currency,
            'period_months' => $months,
            'billing_mode' => $subscription->billing_mode,
            'status' => PaymentStatus::Pending,
            'gateway' => (string) $subscription->gateway,
            'gateway_ref' => $gatewayRef,
            'reference' => self::newReference(),
        ]);

        return $this->markPaid($payment, $gatewayRef, $subscription->gateway_subscription_ref);
    }

    /**
     * A short code the owner can type on a bank transfer: TW- and eight letters and digits that
     * cannot be mistaken for each other.
     */
    public static function newReference(): string
    {
        do {
            $code = 'TW-';

            for ($i = 0; $i < 8; $i++) {
                $code .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
        } while (Payment::withoutWorkspaceScope()->where('reference', $code)->exists());

        return $code;
    }

    private function thank(Payment $payment, Subscription $subscription): void
    {
        $workspace = $this->current->require();
        $paidUntil = $subscription->current_period_end?->toImmutable();

        $this->reminders->sendOnce($subscription, ReminderKind::PaymentReceived, $payment->id, static fn ($owner): PaymentReceivedMail => new PaymentReceivedMail(
            paymentId: $payment->id,
            plan: $payment->plan->key,
            amount: $payment->amount,
            currency: $payment->currency,
            receiptNumber: (string) $payment->receipt_number,
            paidUntil: $paidUntil,
            timezone: $owner->timezone ?? $workspace->timezone,
        ));
    }
}
