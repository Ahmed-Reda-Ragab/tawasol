<?php

declare(strict_types=1);

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Payments and their receipts (S16-07): every member of the workspace may see them; another
 * workspace's payment is not found.
 */
final class PaymentPolicy extends WorkspaceRecordPolicy
{
    public function view(User $user, Payment $payment): Response
    {
        return $this->inCurrentWorkspace($payment);
    }
}
