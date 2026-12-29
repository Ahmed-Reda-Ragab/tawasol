<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * The emails Billing sends the owner (S16-03), each recorded in billing_reminders under a
 * key so it is never sent twice: the days left and the period end for period_ending, the
 * grace end for grace_started, the subscription for expired, the payment for payment_received,
 * "founder" for founder_discount (billing:migrate-beta).
 */
enum ReminderKind: string
{
    case PeriodEnding = 'period_ending';
    case GraceStarted = 'grace_started';
    case Expired = 'expired';
    case PaymentReceived = 'payment_received';
    case FounderDiscount = 'founder_discount';
}
