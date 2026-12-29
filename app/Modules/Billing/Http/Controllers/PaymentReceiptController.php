<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * The receipt of a paid payment (S16-07): a page of its own, made to be printed or saved as a
 * PDF from the browser (no PDF library). Only a paid payment has one.
 */
class PaymentReceiptController extends Controller
{
    public function show(Payment $payment, CurrentWorkspace $current): View
    {
        Gate::authorize('view', $payment);

        abort_unless($payment->isPaid() && $payment->receipt_number !== null, 404);

        return view('billing.payments.receipt', [
            'payment' => $payment->load('plan'),
            'workspace' => $current->require(),
            'owner' => request()->user(),
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
