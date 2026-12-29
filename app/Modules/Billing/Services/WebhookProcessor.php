<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\GatewayEventType;
use App\Modules\Billing\Gateways\GatewayEvent;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\WebhookEvent;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies a verified gateway webhook once (plan §9.4): the event is stored under its unique
 * (gateway, gateway_event_id), then applied and marked processed in one transaction, under a
 * row lock. A repeated delivery finds it processed and does nothing. An event about a payment
 * or a subscription the app does not know is logged and marked processed, so the gateway
 * stops retrying it.
 *
 * A webhook arrives with no workspace: the payment or subscription is found across
 * workspaces, and everything after that runs inside its workspace.
 */
final class WebhookProcessor
{
    public function __construct(
        private readonly PaymentSettlement $settlement,
        private readonly SubscriptionLifecycle $lifecycle,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    /**
     * @return bool whether the event was applied now (false when it had been already)
     */
    public function process(PaymentGateway $gateway, GatewayEvent $event): bool
    {
        $stored = WebhookEvent::query()->createOrFirst(
            ['gateway' => $gateway->key(), 'gateway_event_id' => $event->id],
            ['type' => $event->type->value, 'payload' => $event->payload],
        );

        if ($stored->processed_at !== null) {
            return false;
        }

        return DB::transaction(function () use ($stored, $gateway, $event): bool {
            $locked = WebhookEvent::query()->whereKey($stored->id)->lockForUpdate()->firstOrFail();

            if ($locked->processed_at !== null) {
                return false;
            }

            $this->apply($gateway, $event);

            $locked->forceFill(['processed_at' => now()])->save();

            return true;
        });
    }

    private function apply(PaymentGateway $gateway, GatewayEvent $event): void
    {
        match ($event->type) {
            GatewayEventType::PaymentSucceeded => $this->forPayment($gateway, $event, fn (Payment $payment) => $payment->isPending()
                ? $this->settlement->markPaid($payment, $event->gatewayRef, $event->subscriptionRef)
                : null),
            GatewayEventType::PaymentFailed => $this->forPayment($gateway, $event, fn (Payment $payment) => $this->settlement->markFailed($payment)),
            GatewayEventType::SubscriptionRenewed => $this->forSubscription($gateway, $event, fn (Subscription $subscription) => $this->settlement->recordRenewal($subscription, $event->amount, $event->currency, $event->gatewayRef)),
            GatewayEventType::RenewalFailed => $this->forSubscription($gateway, $event, fn (Subscription $subscription) => $this->lifecycle->renewalFailed($subscription)),
            GatewayEventType::SubscriptionEnded => $this->forSubscription($gateway, $event, fn (Subscription $subscription) => $this->lifecycle->gatewayEnded($subscription)),
        };
    }

    /**
     * @param  Closure(Payment): mixed  $apply
     */
    private function forPayment(PaymentGateway $gateway, GatewayEvent $event, Closure $apply): void
    {
        $payment = $event->paymentReference === null ? null : Payment::withoutWorkspaceScope()
            ->where('gateway', $gateway->key())
            ->where('reference', $event->paymentReference)
            ->first();

        $workspace = $payment === null ? null : $this->workspaces->find($payment->workspace_id);

        if ($payment === null || $workspace === null) {
            Log::warning('A payment gateway webhook names an unknown payment.', ['gateway' => $gateway->key(), 'event' => $event->id]);

            return;
        }

        $this->current->runAs($workspace, static fn () => $apply($payment));
    }

    /**
     * @param  Closure(Subscription): mixed  $apply
     */
    private function forSubscription(PaymentGateway $gateway, GatewayEvent $event, Closure $apply): void
    {
        $subscription = $event->subscriptionRef === null ? null : Subscription::withoutWorkspaceScope()
            ->where('gateway', $gateway->key())
            ->where('gateway_subscription_ref', $event->subscriptionRef)
            ->whereNull('ended_at')
            ->first();

        $workspace = $subscription === null ? null : $this->workspaces->find($subscription->workspace_id);

        if ($subscription === null || $workspace === null) {
            Log::warning('A payment gateway webhook names an unknown subscription.', ['gateway' => $gateway->key(), 'event' => $event->id]);

            return;
        }

        $this->current->runAs($workspace, static fn () => $apply($subscription));
    }
}
