<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Gateways\ManualGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentSettlement;

/**
 * Staff confirm that a pending manual payment arrived (S16-08): it gets its receipt number and
 * starts or extends the workspace's plan. The reason is audited with the staff member.
 */
final class ConfirmManualPayment
{
    public function __construct(
        private readonly PaymentSettlement $settlement,
    ) {}

    /**
     * @throws BillingActionRefused when it is not a manual payment, or no longer pending
     */
    public function handle(User $staff, Payment $payment, string $reason): Payment
    {
        if ($payment->gateway !== ManualGateway::KEY) {
            throw BillingActionRefused::notManual();
        }

        return $this->settlement->markPaid($payment, staffId: (int) $staff->getKey(), reason: $reason);
    }
}
