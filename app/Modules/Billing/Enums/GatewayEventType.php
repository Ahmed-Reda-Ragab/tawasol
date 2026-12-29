<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * What a payment gateway can tell the app through its webhook (plan §9.4), whatever its own
 * names are; each driver maps its events to these.
 *
 * - payment.succeeded / payment.failed: a checkout payment (found by its reference) was paid or refused.
 * - subscription.renewed: the gateway charged a recurring subscription for its next period.
 * - subscription.renewal_failed: that charge failed; the gateway will retry.
 * - subscription.ended: the gateway gave up retrying, or the subscription was canceled on its side.
 */
enum GatewayEventType: string
{
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case SubscriptionRenewed = 'subscription.renewed';
    case RenewalFailed = 'subscription.renewal_failed';
    case SubscriptionEnded = 'subscription.ended';
}
